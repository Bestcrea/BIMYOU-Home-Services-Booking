<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Private per-booking channel: only the client and the tradesperson on a
| booking may listen for its status updates and chat messages.
|
*/

Broadcast::channel('booking.{bookingId}', function (User $user, int $bookingId) {
    $booking = Booking::query()->find($bookingId);

    return $booking !== null && $booking->isParty($user);
});
