<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\DisputeStatus;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DisputeService
{
    public function open(Booking $booking, User $raisedBy, string $reason): Dispute
    {
        if ($booking->status === BookingStatus::Disputed) {
            throw ValidationException::withMessages([
                'booking' => [__('api.dispute_already_disputed')],
            ]);
        }

        if ($booking->disputes()->where('status', DisputeStatus::Open)->exists()) {
            throw ValidationException::withMessages([
                'booking' => [__('api.dispute_already_open')],
            ]);
        }

        $dispute = Dispute::query()->create([
            'booking_id' => $booking->id,
            'raised_by' => $raisedBy->id,
            'reason' => $reason,
            'status' => DisputeStatus::Open,
        ]);

        $booking->forceFill(['status' => BookingStatus::Disputed])->save();

        return $dispute->load(['raisedBy', 'booking']);
    }

    public function resolve(
        Dispute $dispute,
        User $admin,
        DisputeStatus $status,
        string $resolutionNotes,
    ): Dispute {
        if ($dispute->status !== DisputeStatus::Open) {
            throw ValidationException::withMessages([
                'dispute' => ['Only open disputes can be resolved.'],
            ]);
        }

        if (! in_array($status, [DisputeStatus::Resolved, DisputeStatus::Dismissed], true)) {
            throw ValidationException::withMessages([
                'status' => ['Dispute resolution must be resolved or dismissed.'],
            ]);
        }

        $dispute->forceFill([
            'status' => $status,
            'resolved_by_admin_id' => $admin->id,
            'resolution_notes' => $resolutionNotes,
        ])->save();

        $booking = $dispute->booking;
        if ($booking !== null && $booking->status === BookingStatus::Disputed) {
            $booking->forceFill(['status' => BookingStatus::Completed])->save();
        }

        return $dispute->fresh(['raisedBy', 'resolvedByAdmin', 'booking']);
    }
}
