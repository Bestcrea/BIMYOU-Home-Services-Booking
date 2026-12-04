<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceImage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['service_id', 'path', 'sort_order'];

    /**
     * @return BelongsTo<TradespersonService, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(TradespersonService::class, 'service_id');
    }

    public function url(): ?string
    {
        return Uploads::url($this->path);
    }
}
