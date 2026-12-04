<div>
    <h1 class="text-2xl font-bold text-imperial-blue mb-6">Bookings</h1>

    <div class="mb-4">
        <select wire:model.live="statusFilter" class="rounded-md border-gray-300 text-sm">
            <option value="">All statuses</option>
            @foreach (\App\Enums\BookingStatus::cases() as $status)
                <option value="{{ $status->value }}">{{ str_replace('_', ' ', $status->value) }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">ID</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Tradesperson</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Category</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Scheduled</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($bookings as $booking)
                    <tr wire:key="booking-{{ $booking->id }}">
                        <td class="px-4 py-3">#{{ $booking->id }}</td>
                        <td class="px-4 py-3">{{ $booking->client->name }}</td>
                        <td class="px-4 py-3">{{ $booking->tradesperson?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $booking->category->name }}</td>
                        <td class="px-4 py-3 capitalize">{{ str_replace('_', ' ', $booking->status->value) }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $booking->scheduled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="text-imperial-blue hover:underline">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>
</div>
