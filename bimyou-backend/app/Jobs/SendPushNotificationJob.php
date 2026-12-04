<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\PushServiceInterface;
use App\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $notificationId,
    ) {}

    public function handle(PushServiceInterface $push): void
    {
        $notification = Notification::query()->with('user')->find($this->notificationId);

        if ($notification === null || $notification->user === null) {
            return;
        }

        // The user switched push OFF in the menu: the in-app inbox still gets the notification.
        if (! $notification->user->push_enabled) {
            return;
        }

        $push->send($notification->user, $notification->type, $notification->payload);
    }
}
