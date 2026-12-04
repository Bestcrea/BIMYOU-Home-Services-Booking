<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\DisputeStatus;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function create(User $user): bool
    {
        return $user->isClient();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $booking->isParty($user);
    }

    public function viewClientList(User $user): bool
    {
        return $user->isClient();
    }

    public function viewTradespersonList(User $user): bool
    {
        return $user->isTradesperson();
    }

    public function message(User $user, Booking $booking): bool
    {
        return $booking->isParty($user);
    }

    public function pay(User $user, Booking $booking): bool
    {
        return $user->isClient()
            && $booking->client_id === $user->id
            && $booking->status === BookingStatus::Completed
            && $booking->payment === null;
    }

    public function review(User $user, Booking $booking): bool
    {
        return $user->isClient()
            && $booking->client_id === $user->id
            && $booking->status === BookingStatus::Completed;
    }

    public function dispute(User $user, Booking $booking): bool
    {
        return $booking->isParty($user)
            && $booking->status !== BookingStatus::Disputed
            && ! $booking->disputes()->where('status', DisputeStatus::Open)->exists();
    }

    public function updateStatus(User $user, Booking $booking, BookingStatus $to): bool
    {
        $proTransitions = [
            BookingStatus::Accepted,
            BookingStatus::InProgress,
            BookingStatus::Completed,
        ];

        if (in_array($to, $proTransitions, true)) {
            return $this->isAssignedOrAcceptingPro($user, $booking);
        }

        if ($to === BookingStatus::Cancelled) {
            return $booking->isParty($user);
        }

        return false;
    }

    public function isAssignedOrAcceptingPro(User $user, Booking $booking): bool
    {
        if (! $user->isTradesperson()) {
            return false;
        }

        if ($booking->status === BookingStatus::Pending && $booking->tradesperson_id === null) {
            return true;
        }

        return $booking->tradesperson_id === $user->id;
    }
}
