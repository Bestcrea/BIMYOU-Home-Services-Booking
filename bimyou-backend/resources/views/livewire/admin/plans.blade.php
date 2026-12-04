<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-imperial-blue">Plans</h1>
        <button wire:click="create" class="rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white hover:bg-imperial-blue/90">Add plan</button>
    </div>
    <p class="mb-4 text-sm text-gray-600">Plans are shown on the home page and are informational: no payment is taken from them. Leave the price empty for plans without a fixed price (the price note, or "On request", is shown instead).</p>

    @if ($showForm)
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6">
            <h2 class="font-semibold mb-4">{{ $editingId ? 'Edit plan' : 'New plan' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                    <input wire:model="name" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    @error('name') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Audience</label>
                    <select wire:model="audience" class="w-full rounded-md border-gray-300 text-sm">
                        @foreach ($audiences as $a)
                            <option value="{{ $a->value }}">{{ $a->label() }}</option>
                        @endforeach
                    </select>
                    @error('audience') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <input wire:model="description" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    @error('description') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Price (e.g. 49.00, empty = no fixed price)</label>
                    <input wire:model="price" type="text" inputmode="decimal" class="w-full rounded-md border-gray-300 text-sm">
                    @error('price') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Billing period</label>
                    <select wire:model="billing_period" class="w-full rounded-md border-gray-300 text-sm">
                        <option value="">—</option>
                        @foreach ($periods as $p)
                            <option value="{{ $p->value }}">{{ $p->label() }}</option>
                        @endforeach
                    </select>
                    @error('billing_period') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Price note (shown when there is no price)</label>
                    <input wire:model="price_note" type="text" class="w-full rounded-md border-gray-300 text-sm">
                    @error('price_note') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Features (one per line)</label>
                    <textarea wire:model="features" rows="5" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                    @error('features') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Order</label>
                    <input wire:model="sort_order" type="number" min="0" class="w-full rounded-md border-gray-300 text-sm">
                    @error('sort_order') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end gap-6">
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input wire:model="is_featured" type="checkbox" class="rounded border-gray-300"> Featured</label>
                    <label class="flex items-center gap-2 text-sm text-gray-700"><input wire:model="is_active" type="checkbox" class="rounded border-gray-300"> Active</label>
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
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Name</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Audience</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Price</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($plans as $plan)
                    <tr wire:key="plan-{{ $plan->id }}">
                        <td class="px-4 py-3">{{ $plan->sort_order }}</td>
                        <td class="px-4 py-3">{{ $plan->name }} @if ($plan->is_featured) <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">Featured</span> @endif</td>
                        <td class="px-4 py-3">{{ $plan->audience->label() }}</td>
                        <td class="px-4 py-3">{{ $plan->price_minor === null ? ($plan->price_note ?: '—') : \App\Support\Money::format($plan->price_minor, \App\Support\PublicSite::currency()) }}</td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $plan->id }})" class="{{ $plan->is_active ? 'text-green-700' : 'text-gray-400' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <button wire:click="edit({{ $plan->id }})" class="text-imperial-blue hover:underline">Edit</button>
                            <button wire:click="delete({{ $plan->id }})" wire:confirm="Delete this plan?" class="text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No plans yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
