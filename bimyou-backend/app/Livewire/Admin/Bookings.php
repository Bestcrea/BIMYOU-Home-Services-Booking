<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Booking;
use Livewire\WithPagination;

class Bookings extends AdminComponent
{
    use WithPagination;

    public string $statusFilter = '';

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $bookings = Booking::query()
            ->with(['client', 'tradesperson', 'category'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.bookings', ['bookings' => $bookings]);
    }
}
