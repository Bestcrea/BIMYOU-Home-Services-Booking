<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Payment;
use App\Services\PaymentService;
use Livewire\WithPagination;

class Payouts extends AdminComponent
{
    use WithPagination;

    public string $statusFilter = '';

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function refund(int $paymentId, PaymentService $payments): void
    {
        $payment = Payment::query()->findOrFail($paymentId);
        $payments->refund($payment);
        session()->flash('status', 'Payment refunded.');
    }

    public function render()
    {
        $payments = Payment::query()
            ->with(['booking.client', 'booking.tradesperson'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('paid_at')
            ->paginate(15);

        return view('livewire.admin.payouts', ['payments' => $payments]);
    }
}
