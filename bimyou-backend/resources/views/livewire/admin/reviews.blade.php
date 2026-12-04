<div>
    <h1 class="text-2xl font-bold text-imperial-blue mb-6">Reviews</h1>

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Client</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Tradesperson</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Rating</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Comment</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Date</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($reviews as $review)
                    <tr wire:key="review-{{ $review->id }}">
                        <td class="px-4 py-3">{{ $review->client->name }}</td>
                        <td class="px-4 py-3">{{ $review->tradesperson->name }}</td>
                        <td class="px-4 py-3">{{ $review->rating }}/5</td>
                        <td class="px-4 py-3 text-gray-600 max-w-xs truncate">{{ $review->comment ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $review->created_at->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="remove({{ $review->id }})" wire:confirm="Remove this review?" class="text-red-600 hover:underline">Remove</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reviews->links() }}</div>
</div>
