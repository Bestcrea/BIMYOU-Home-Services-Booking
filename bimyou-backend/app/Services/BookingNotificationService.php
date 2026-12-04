<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\TradespersonProfile;
use App\Models\User;
use Illuminate\Support\Collection;

class BookingNotificationService
{
    public function __construct(
        private readonly TradespersonDiscoveryService $discovery,
    ) {}

    public function notifyNewBooking(Booking $booking): void
    {
        if ($booking->tradesperson_id !== null) {
            $this->notify($booking->tradesperson_id, 'booking.offered', [
                'booking_id' => $booking->id,
                'direct' => true,
            ]);

            return;
        }

        $nearby = $this->discovery->nearbyApprovedInCategory(
            $booking->category_id,
            (float) $booking->lat,
            (float) $booking->lng,
        );

        $nearby->each(function (TradespersonProfile $profile) use ($booking): void {
            $this->notify($profile->user_id, 'booking.offered', [
                'booking_id' => $booking->id,
                'direct' => false,
            ]);
        });
    }

    public function notifyStatusChanged(Booking $booking, User $actor): void
    {
        $recipientIds = Collection::make([$booking->client_id, $booking->tradesperson_id])
            ->filter()
            ->reject(fn (int $id): bool => $id === $actor->id)
            ->unique()
            ->values();

        foreach ($recipientIds as $userId) {
            $this->notify((int) $userId, 'booking.status_changed', [
                'booking_id' => $booking->id,
                'status' => $booking->status->value,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function notify(int $userId, string $type, array $payload): void
    {
        Notification::query()->create([
            'user_id' => $userId,
            'type' => $type,
            'payload' => $payload,
        ]);
    }
}
