<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VerificationStatus;
use Database\Factories\TradespersonProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TradespersonProfile extends Model
{
    /** @use HasFactory<TradespersonProfileFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'bio',
        'address',
        'city',
        'years_experience',
        'verification_status',
        'service_radius_km',
        'lat',
        'lng',
        'rating_avg',
        'jobs_completed',
        'payout_details_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'years_experience' => 'integer',
            'service_radius_km' => 'integer',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'rating_avg' => 'decimal:2',
            'jobs_completed' => 'integer',
            'payout_details_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<TradespersonService, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(TradespersonService::class, 'tradesperson_id');
    }

    /**
     * @return HasMany<PortfolioImage, $this>
     */
    public function portfolioImages(): HasMany
    {
        return $this->hasMany(PortfolioImage::class, 'tradesperson_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'tradesperson_id');
    }
}
