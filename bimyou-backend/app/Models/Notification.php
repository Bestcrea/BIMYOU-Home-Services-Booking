<?php

declare(strict_types=1);

namespace App\Models;

use App\Jobs\SendPushNotificationJob;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'payload',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'read_at' => 'datetime',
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
     * Fan out to the push provider (stubbed by default) whenever a
     * notification row is created, regardless of which service created it.
     */
    protected static function booted(): void
    {
        static::created(function (self $notification): void {
            SendPushNotificationJob::dispatch($notification->id);
        });
    }
}
