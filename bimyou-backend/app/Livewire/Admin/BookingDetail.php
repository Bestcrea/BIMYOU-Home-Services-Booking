<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\DisputeStatus;
use App\Models\Booking;
use App\Services\DisputeService;
use App\Support\Uploads;
use Illuminate\Validation\Rule;

class BookingDetail extends AdminComponent
{
    public Booking $booking;

    public string $resolutionStatus = 'resolved';

    public string $resolutionNotes = '';

    public function mount(Booking $booking): void
    {
        $this->booking = $booking->load([
            'client',
            'tradesperson',
            'category',
            'messages.sender',
            'payment',
            'review',
            'disputes.raisedBy',
            'disputes.resolvedByAdmin',
        ]);
    }

    public function resolveDispute(int $disputeId, DisputeService $disputes): void
    {
        $this->validate([
            'resolutionStatus' => ['required', Rule::in(['resolved', 'dismissed'])],
            'resolutionNotes' => ['required', 'string', 'max:2000'],
        ]);

        $dispute = $this->booking->disputes()->findOrFail($disputeId);
        $status = DisputeStatus::from($this->resolutionStatus);

        $disputes->resolve($dispute, auth()->user(), $status, $this->resolutionNotes);

        $this->booking->refresh()->load([
            'client',
            'tradesperson',
            'category',
            'messages.sender',
            'payment',
            'review',
            'disputes.raisedBy',
            'disputes.resolvedByAdmin',
        ]);

        $this->resolutionNotes = '';
        session()->flash('status', 'Dispute resolved.');
    }

    public function render()
    {
        return view('livewire.admin.booking-detail', [
            'uploads' => Uploads::class,
        ]);
    }
}
