<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioImage extends Model
{
    /** Most photos one professional can keep in the portfolio. */
    public const LIMIT = 12;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tradesperson_id',
        'path',
        'caption',
        'sort_order',
    ];

    public function url(): ?string
    {
        return Uploads::url($this->path);
    }

    /**
     * @return BelongsTo<TradespersonProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(TradespersonProfile::class, 'tradesperson_id');
    }
}
