<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PriceType;
use Database\Factories\TradespersonServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TradespersonService extends Model
{
    /** @use HasFactory<TradespersonServiceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tradesperson_id',
        'category_id',
        'title',
        'price_type',
        'base_price',
        'description',
        'cover_path',
        'address',
        'city',
        'phone',
        'whatsapp',
        'availability',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_type' => PriceType::class,
            'base_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Photos of the service, in display order (the first is the cover).
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<ServiceImage, $this>
     */
    public function images(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ServiceImage::class, 'service_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<TradespersonProfile, $this>
     */
    public function tradesperson(): BelongsTo
    {
        return $this->belongsTo(TradespersonProfile::class, 'tradesperson_id');
    }

    /**
     * @return BelongsTo<ServiceCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    /** The title shown to visitors: the professional's own title, else the category name. */
    public function displayTitle(): string
    {
        $title = trim((string) $this->title);

        if ($title !== '') {
            return $title;
        }

        return $this->category?->name !== null ? __($this->category->name) : '';
    }

    /**
     * Cover image of the service: its own cover, else the first photo of the
     * professional's portfolio, else null (the page then shows a category icon).
     */
    public function coverUrl(): ?string
    {
        if (filled($this->cover_path)) {
            return \App\Support\Uploads::url($this->cover_path);
        }

        $photo = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        if ($photo !== null) {
            return $photo->url();
        }

        $first = $this->tradesperson?->portfolioImages->first();

        return $first?->url();
    }

    /** City of the service, else the professional's city. */
    public function displayCity(): string
    {
        return trim((string) ($this->city ?: $this->tradesperson?->city));
    }

    /**
     * @param  Builder<TradespersonService>  $query
     * @return Builder<TradespersonService>
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
