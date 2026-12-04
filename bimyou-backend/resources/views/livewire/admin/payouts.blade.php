@php use App\Support\Money; use App\Enums\PaymentStatus; @endphp
<div>
    <h1 class="text-2xl font-bold text-imperial-blue mb-6">Payouts</h1>

    <div class="mb-4">
        <select wire:model.live="statusFilter" class="rounded-md border-gray-300 text-sm">
            <option value="">All statuses</option>
            @foreach (PaymentStatus::cases() as $status)
                <option value="{{ $status->value }}">{{ ucfirst($status->value) }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">ID</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Booking</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Amount</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Platform fee</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Payout</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($payments as $payment)
                    <tr wire:key="payment-{{ $payment->id }}">
                        <td class="px-4 py-3">#{{ $payment->id }}</td>
                        <td class="px-4 py-3">#{{ $payment->booking_id }}</td>
                        <td class="px-4 py-3">{{ Money::format($payment->amount) }}</td>
                        <td class="px-4 py-3">{{ Money::format($payment->platform_fee) }}</td>
                        <td class="px-4 py-3">{{ Money::format($payment->payout_amount) }}</td>
                        <td class="px-4 py-3 capitalize">{{ $payment->status->value }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($payment->status === PaymentStatus::Captured)
                                <button wire:click="refund({{ $payment->id }})" wire:confirm="Refund this payment?" class="text-red-600 hover:underline">Refund</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
</div>
