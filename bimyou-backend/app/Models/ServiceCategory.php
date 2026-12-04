<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ServiceCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    /** @use HasFactory<ServiceCategoryFactory> */
    use HasFactory;

    /** Name and slug of the category dedicated to selling land and houses. */
    public const REAL_ESTATE_NAME = 'Land & Houses for Sale';

    public const REAL_ESTATE_SLUG = 'land-houses-for-sale';

    /**
     * Specialisms of the real-estate category: slug => property type used to filter the listings.
     *
     * @var array<string, string>
     */
    public const REAL_ESTATE_TYPES = [
        'land-houses-for-sale-land-for-sale' => 'land',
        'land-houses-for-sale-houses-for-sale' => 'house',
        'land-houses-for-sale-villas-for-sale' => 'villa',
        'land-houses-for-sale-apartments-for-sale' => 'apartment',
        'land-houses-for-sale-riads-for-sale' => 'riad',
        'land-houses-for-sale-farms-for-sale' => 'farm',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'icon',
        'parent_id',
    ];

    /**
     * The real-estate category and its specialisms are not booked like a trade:
     * they lead to the property listings for sale.
     */
    public function isRealEstate(): bool
    {
        return $this->slug === self::REAL_ESTATE_SLUG
            || str_starts_with((string) $this->slug, self::REAL_ESTATE_SLUG.'-');
    }

    /**
     * Where a visitor lands when choosing this category on the public site.
     */
    public function publicUrl(): string
    {
        if ($this->isRealEstate()) {
            $query = ['listing_type' => 'sale'];
            $type = self::REAL_ESTATE_TYPES[(string) $this->slug] ?? null;

            if ($type !== null) {
                $query['property_type'] = $type;
            }

            return route('properties.index', $query);
        }

        return route('services.show', $this->slug);
    }

    /**
     * @return BelongsTo<ServiceCategory, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<ServiceCategory, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<TradespersonService, $this>
     */
    public function tradespersonServices(): HasMany
    {
        return $this->hasMany(TradespersonService::class, 'category_id');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'category_id');
    }
}
