<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Validation\ValidationException;

class BookingStatusPolicy
{
    /**
     * @var array<string, list<BookingStatus>>
     */
    private const TRANSITIONS = [
        'pending' => [BookingStatus::Accepted, BookingStatus::Cancelled],
        'accepted' => [BookingStatus::InProgress, BookingStatus::Cancelled],
        'in_progress' => [BookingStatus::Completed],
        'completed' => [],
        'cancelled' => [],
        'disputed' => [],
    ];

    /**
     * @throws ValidationException
     */
    public function assertTransition(Booking $booking, BookingStatus $to): void
    {
        $from = $booking->status;
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => [__('api.booking_invalid_transition', [
                    'from' => $from->value,
                    'to' => $to->value,
                ])],
            ]);
        }
    }
}
