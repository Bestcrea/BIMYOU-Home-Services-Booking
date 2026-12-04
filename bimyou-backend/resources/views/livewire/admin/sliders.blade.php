<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-imperial-blue">Sliders</h1>
        <button wire:click="create" class="rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white hover:bg-imperial-blue/90">Add slider</button>
    </div>

    @if ($showForm)
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6">
            <h2 class="font-semibold mb-4">{{ $editingId ? 'Edit slider' : 'New slider' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                    <input wire:model="title" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Link URL</label>
                    <input wire:model="link_url" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    @error('link_url') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Image {{ $editingId ? '(leave empty to keep current)' : '' }}</label>
                    <input wire:model="image" type="file" accept="image/*" class="w-full text-sm">
                    @error('image') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @if ($image) <img src="{{ $image->temporaryUrl() }}" class="mt-2 h-16 rounded"> @endif
                </div>
                <div class="flex items-center gap-2">
                    <input wire:model="is_active" type="checkbox" id="slider-active" class="rounded border-gray-300">
                    <label for="slider-active" class="text-sm text-gray-700">Active</label>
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
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Order</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Image</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Title</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($sliders as $slider)
                    <tr wire:key="slider-{{ $slider->id }}">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <button wire:click="moveUp({{ $slider->id }})" class="text-gray-500 hover:text-imperial-blue">&uarr;</button>
                            <button wire:click="moveDown({{ $slider->id }})" class="text-gray-500 hover:text-imperial-blue">&darr;</button>
                        </td>
                        <td class="px-4 py-3">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk(config('bimyou.uploads_disk'))->url($slider->image_path) }}" class="h-10 w-16 object-cover rounded">
                        </td>
                        <td class="px-4 py-3">{{ $slider->title }}</td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $slider->id }})" class="{{ $slider->is_active ? 'text-green-700' : 'text-gray-400' }}">
                                {{ $slider->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <button wire:click="edit({{ $slider->id }})" class="text-imperial-blue hover:underline">Edit</button>
                            <button wire:click="delete({{ $slider->id }})" wire:confirm="Delete this slider?" class="text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sliders->links() }}</div>
</div>
