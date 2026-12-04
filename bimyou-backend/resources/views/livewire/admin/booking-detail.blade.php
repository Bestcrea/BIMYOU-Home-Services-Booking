@php use App\Support\Money; use App\Enums\DisputeStatus; @endphp
<div>
    <div class="mb-6">
        <a href="{{ route('admin.bookings') }}" class="text-sm text-imperial-blue hover:underline">← Back to bookings</a>
        <h1 class="text-2xl font-bold text-imperial-blue mt-2">Booking #{{ $booking->id }}</h1>
        <p class="text-sm text-gray-500 capitalize">{{ str_replace('_', ' ', $booking->status->value) }} · {{ $booking->category->name }}</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <section class="bg-white rounded-lg border border-gray-200 p-5">
                <h2 class="font-semibold mb-3">Details</h2>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-gray-500">Client</dt><dd>{{ $booking->client->name }}</dd></div>
                    <div><dt class="text-gray-500">Tradesperson</dt><dd>{{ $booking->tradesperson?->name ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Address</dt><dd>{{ $booking->address }}</dd></div>
                    <div><dt class="text-gray-500">Scheduled</dt><dd>{{ $booking->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
                </dl>
                <p class="mt-3 text-sm text-gray-700">{{ $booking->description }}</p>
            </section>

            <section class="bg-white rounded-lg border border-gray-200 p-5">
                <h2 class="font-semibold mb-3">Timeline</h2>
                <ul class="space-y-3 text-sm">
                    <li class="flex gap-3">
                        <span class="text-gray-400 shrink-0">{{ $booking->created_at->format('Y-m-d H:i') }}</span>
                        <span>Booking created ({{ $booking->status->value }})</span>
                    </li>
                    @foreach ($booking->messages as $message)
                        <li class="flex gap-3" wire:key="msg-{{ $message->id }}">
                            <span class="text-gray-400 shrink-0">{{ $message->created_at->format('Y-m-d H:i') }}</span>
                            <div>
                                <span class="font-medium">{{ $message->sender->name }}:</span> {{ $message->body }}
                                @if ($message->attachment_path)
                                    <a href="{{ route('admin.messages.attachment', $message) }}" target="_blank" class="block text-imperial-blue hover:underline text-xs mt-1">View attachment</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                    @if ($booking->payment)
                        <li class="flex gap-3">
                            <span class="text-gray-400 shrink-0">{{ $booking->payment->paid_at?->format('Y-m-d H:i') }}</span>
                            <span>Payment captured — {{ Money::format($booking->payment->amount) }}</span>
                        </li>
                    @endif
                    @if ($booking->review)
                        <li class="flex gap-3">
                            <span class="text-gray-400 shrink-0">{{ $booking->review->created_at->format('Y-m-d H:i') }}</span>
                            <span>Review submitted ({{ $booking->review->rating }}/5)</span>
                        </li>
                    @endif
                    @foreach ($booking->disputes as $dispute)
                        <li class="flex gap-3" wire:key="dispute-{{ $dispute->id }}">
                            <span class="text-gray-400 shrink-0">{{ $dispute->created_at->format('Y-m-d H:i') }}</span>
                            <span>Dispute opened by {{ $dispute->raisedBy->name }}: {{ $dispute->reason }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="space-y-6">
            @foreach ($booking->disputes as $dispute)
                @if ($dispute->status === DisputeStatus::Open)
                    <section class="bg-white rounded-lg border border-amber-200 p-5" wire:key="resolve-{{ $dispute->id }}">
                        <h2 class="font-semibold text-amber-800 mb-3">Resolve dispute</h2>
                        <p class="text-sm text-gray-600 mb-3">{{ $dispute->reason }}</p>
                        <form wire:submit="resolveDispute({{ $dispute->id }})" class="space-y-3">
                            <select wire:model="resolutionStatus" class="w-full rounded-md border-gray-300 text-sm">
                                <option value="resolved">Resolved</option>
                                <option value="dismissed">Dismissed</option>
                            </select>
                            <textarea wire:model="resolutionNotes" rows="3" placeholder="Resolution notes…" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                            @error('resolutionNotes') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                            <button type="submit" class="w-full rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white">Submit resolution</button>
                        </form>
                    </section>
                @else
                    <section class="bg-white rounded-lg border border-gray-200 p-5" wire:key="resolved-{{ $dispute->id }}">
                        <h2 class="font-semibold mb-2">Dispute {{ $dispute->status->value }}</h2>
                        <p class="text-sm text-gray-600">{{ $dispute->resolution_notes }}</p>
                    </section>
                @endif
            @endforeach
        </div>
    </div>
</div>
