<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-imperial-blue">Offers</h1>
        <button wire:click="create" class="rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white hover:bg-imperial-blue/90">Add offer</button>
    </div>

    @if ($showForm)
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6">
            <h2 class="font-semibold mb-4">{{ $editingId ? 'Edit offer' : 'New offer' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                    <input wire:model="title" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea wire:model="description" rows="3" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                    @error('description') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category (optional)</label>
                    <select wire:model="category_id" class="w-full rounded-md border-gray-300 text-sm">
                        <option value="">None</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Image {{ $editingId ? '(leave empty to keep current)' : '' }}</label>
                    <input wire:model="image" type="file" accept="image/*" class="w-full text-sm">
                    @error('image') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Starts at</label>
                    <input wire:model="starts_at" type="datetime-local" class="w-full rounded-md border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ends at</label>
                    <input wire:model="ends_at" type="datetime-local" class="w-full rounded-md border-gray-300 text-sm">
                    @error('ends_at') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center gap-2">
                    <input wire:model="is_active" type="checkbox" id="offer-active" class="rounded border-gray-300">
                    <label for="offer-active" class="text-sm text-gray-700">Active</label>
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white">Save</button>
                    <button type="button" wire:click="cancel" class="rounded-md border border-gray-300 px-4 py-2 text-sm">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Title</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Category</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Window</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($offers as $offer)
                    <tr wire:key="offer-{{ $offer->id }}">
                        <td class="px-4 py-3">{{ $offer->title }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $offer->category?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $offer->starts_at?->format('d/m/Y') ?? '—' }} → {{ $offer->ends_at?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $offer->id }})" class="{{ $offer->is_active ? 'text-green-700' : 'text-gray-400' }}">
                                {{ $offer->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <button wire:click="edit({{ $offer->id }})" class="text-imperial-blue hover:underline">Edit</button>
                            <button wire:click="delete({{ $offer->id }})" wire:confirm="Delete this offer?" class="text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $offers->links() }}</div>
</div>
