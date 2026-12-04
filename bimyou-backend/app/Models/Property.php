<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PropertyAmenity;
use App\Enums\PropertyListingType;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Support\Money;
use App\Support\PublicSite;
use App\Support\Uploads;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    /** Sort keys accepted by the public listing (anything else falls back to "newest"). */
    public const SORTS = ['newest', 'price_asc', 'price_desc', 'surface_desc'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'listing_type',
        'property_type',
        'status',
        'rejection_reason',
        'price_minor',
        'city',
        'district',
        'address',
        'lat',
        'lng',
        'surface_m2',
        'land_area_m2',
        'living_area_m2',
        'bedrooms',
        'bathrooms',
        'living_rooms',
        'floor',
        'floors_total',
        'parking_spaces',
        'year_built',
        'condition',
        'available_from',
        'land_use',
        'frontage_m',
        'road_access',
        'urban_info',
        'amenities',
        'is_featured',
        'views_count',
        'published_at',
        'reviewed_at',
        'reviewed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'listing_type' => PropertyListingType::class,
            'property_type' => PropertyType::class,
            'status' => PropertyStatus::class,
            'price_minor' => 'integer',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'surface_m2' => 'integer',
            'land_area_m2' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'floor' => 'integer',
            'year_built' => 'integer',
            'living_area_m2' => 'integer',
            'living_rooms' => 'integer',
            'floors_total' => 'integer',
            'parking_spaces' => 'integer',
            'frontage_m' => 'integer',
            'road_access' => 'boolean',
            'available_from' => 'date',
            'amenities' => 'array',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
            'published_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $property): void {
            if ($property->slug === null || $property->slug === '') {
                $property->slug = self::makeSlug($property->title);
            }
        });

        // Photos are files on disk: remove them together with the listing.
        static::deleting(function (self $property): void {
            $disk = Storage::disk(Uploads::disk());

            foreach ($property->images()->pluck('path') as $path) {
                $disk->delete($path);
            }

            $property->images()->delete();
            $property->inquiries()->delete();
        });
    }

    public static function makeSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 60, '');
        $base = trim($base, '-') !== '' ? trim($base, '-') : 'property';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (self::query()->where('slug', $slug)->exists());

        return $slug;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<PropertyImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<PropertyInquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(PropertyInquiry::class);
    }

    /**
     * @param  Builder<Property>  $query
     * @return Builder<Property>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('properties.status', PropertyStatus::Published->value);
    }

    /**
     * Public listing filters. Prices are in minor units. Unknown values are ignored.
     *
     * @param  Builder<Property>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Property>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $listing = PropertyListingType::tryFrom((string) ($filters['listing_type'] ?? ''));
        $type = PropertyType::tryFrom((string) ($filters['property_type'] ?? ''));
        $city = trim((string) ($filters['city'] ?? ''));
        $search = trim((string) ($filters['q'] ?? ''));
        $district = trim((string) ($filters['district'] ?? ''));

        $query
            ->when($district !== '', fn (Builder $q) => $q->whereRaw('LOWER(district) = ?', [mb_strtolower($district)]))
            ->when($listing !== null, fn (Builder $q) => $q->where('listing_type', $listing->value))
            ->when($type !== null, fn (Builder $q) => $q->where('property_type', $type->value))
            ->when($city !== '', fn (Builder $q) => $q->whereRaw('LOWER(city) = ?', [mb_strtolower($city)]))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $like = PublicSite::likeContains(mb_substr($search, 0, 60));

                $q->where(function (Builder $match) use ($like): void {
                    $match->whereRaw("title LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("city LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("district LIKE ? ESCAPE '!'", [$like]);
                });
            });

        foreach ([['min_price', 'price_minor', '>='], ['max_price', 'price_minor', '<='], ['min_surface', 'surface_m2', '>='], ['max_surface', 'surface_m2', '<='], ['bedrooms', 'bedrooms', '>=']] as [$key, $column, $operator]) {
            $value = $filters[$key] ?? null;

            if (is_numeric($value) && (int) $value >= 0) {
                $query->where($column, $operator, (int) $value);
            }
        }

        $sort = in_array($filters['sort'] ?? null, self::SORTS, true) ? $filters['sort'] : 'newest';

        match ($sort) {
            'price_asc' => $query->orderBy('price_minor')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price_minor')->orderByDesc('id'),
            'surface_desc' => $query->orderByDesc('surface_m2')->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id'),
        };

        return $query;
    }

    public function isPublished(): bool
    {
        return $this->status === PropertyStatus::Published;
    }

    /**
     * "€250,000.00" or "€1,200.00 / month" (the amount keeps its order inside Arabic text).
     */
    public function priceLabel(): string
    {
        $price = "\u{2066}".Money::format($this->price_minor, PublicSite::currency())."\u{2069}";

        return $this->listing_type === PropertyListingType::Rent
            ? __(':price / month', ['price' => $price])
            : $price;
    }

    public function coverUrl(): ?string
    {
        $image = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        return $image?->url();
    }

    /**
     * @return list<PropertyAmenity>
     */
    public function amenityList(): array
    {
        $amenities = [];

        foreach ((array) $this->amenities as $value) {
            $amenity = is_string($value) ? PropertyAmenity::tryFrom($value) : null;

            if ($amenity !== null) {
                $amenities[] = $amenity;
            }
        }

        return $amenities;
    }

    public function hasRooms(): bool
    {
        return $this->property_type->hasRooms();
    }

    /**
     * Location line shown on cards: "District, City".
     */
    public function locationLabel(): string
    {
        return collect([$this->district, $this->city])->filter()->implode(', ');
    }
}
