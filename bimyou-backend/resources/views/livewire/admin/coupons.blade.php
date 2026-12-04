<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-imperial-blue">Coupons</h1>
        <button wire:click="create" class="rounded-md bg-imperial-blue px-4 py-2 text-sm font-semibold text-white hover:bg-imperial-blue/90">Add coupon</button>
    </div>

    @if ($showForm)
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6">
            <h2 class="font-semibold mb-4">{{ $editingId ? 'Edit coupon' : 'New coupon' }}</h2>
            <form wire:submit="save" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Code</label>
                    <input wire:model="code" type="text" class="w-full rounded-md border-gray-300 text-sm uppercase">
                    @error('code') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Discount type</label>
                    <select wire:model="discount_type" class="w-full rounded-md border-gray-300 text-sm">
                        <option value="percent">Percent</option>
                        <option value="fixed">Fixed amount</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Discount value ({{ $discount_type === 'percent' ? 'basis points, 1000 = 10%' : 'minor units, e.g. cents' }})
                    </label>
                    <input wire:model="discount_value" type="number" class="w-full rounded-md border-gray-300 text-sm">
                    @error('discount_value') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max uses (optional)</label>
                    <input wire:model="max_uses" type="number" class="w-full rounded-md border-gray-300 text-sm">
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
                    <input wire:model="is_active" type="checkbox" id="coupon-active" class="rounded border-gray-300">
                    <label for="coupon-active" class="text-sm text-gray-700">Active</label>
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
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Code</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Discount</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Used</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Window</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($coupons as $coupon)
                    <tr wire:key="coupon-{{ $coupon->id }}">
                        <td class="px-4 py-3 font-mono">{{ $coupon->code }}</td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $coupon->discount_type->value === 'percent' ? ($coupon->discount_value / 100).'%' : number_format($coupon->discount_value / 100, 2) }}
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}</td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $coupon->starts_at?->format('d/m/Y') ?? '—' }} → {{ $coupon->ends_at?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $coupon->id }})" class="{{ $coupon->is_active ? 'text-green-700' : 'text-gray-400' }}">
                                {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <button wire:click="edit({{ $coupon->id }})" class="text-imperial-blue hover:underline">Edit</button>
                            <button wire:click="delete({{ $coupon->id }})" wire:confirm="Delete this coupon?" class="text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $coupons->links() }}</div>
</div>
