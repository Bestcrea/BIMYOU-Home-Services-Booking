<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BillingPeriod;
use App\Enums\PlanAudience;
use App\Support\Money;
use App\Support\PublicSite;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'audience',
        'name',
        'slug',
        'description',
        'price_minor',
        'price_note',
        'billing_period',
        'features',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => PlanAudience::class,
            'billing_period' => BillingPeriod::class,
            'price_minor' => 'integer',
            'features' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Headline price shown on the card: "Free", "€29.00", the price note or "On request".
     * Seeded names and notes are English keys that are translated; text typed by an admin is shown as is.
     */
    public function priceLabel(): string
    {
        if ($this->price_minor === null) {
            if ($this->price_note !== null && $this->price_note !== '') {
                return __($this->price_note);
            }

            if ($this->audience === PlanAudience::Professional) {
                return __(':pct% platform fee', ['pct' => config('bimyou.platform_fee_pct')]);
            }

            return __('On request');
        }

        if ($this->price_minor === 0) {
            return __('Free');
        }

        return "\u{2066}".Money::format($this->price_minor, PublicSite::currency())."\u{2069}";
    }

    /**
     * "per month" / "per year" / "one-time", or null when the plan has no recurring price.
     */
    public function periodLabel(): ?string
    {
        if ($this->price_minor === null || $this->price_minor === 0 || $this->billing_period === null) {
            return null;
        }

        return __($this->billing_period->label());
    }

    /**
     * @return list<string>
     */
    public function featureList(): array
    {
        return array_values(array_filter(
            (array) $this->features,
            static fn ($feature): bool => is_string($feature) && trim($feature) !== '',
        ));
    }
}
