@php use App\Support\Money; use App\Support\PublicSite; use App\Enums\PropertyStatus; @endphp
<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-imperial-blue">Properties</h1>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <button wire:click="$set('status', 'all')" class="rounded-full px-3 py-1 text-sm {{ $status === 'all' ? 'bg-imperial-blue text-white' : 'bg-white border border-gray-200 text-gray-700' }}">All</button>
        @foreach ($statuses as $s)
            <button wire:click="$set('status', '{{ $s->value }}')" class="rounded-full px-3 py-1 text-sm {{ $status === $s->value ? 'bg-imperial-blue text-white' : 'bg-white border border-gray-200 text-gray-700' }}">
                {{ $s->label() }} ({{ (int) ($counts[$s->value] ?? 0) }})
            </button>
        @endforeach
        <input wire:model.live.debounce.400ms="search" type="search" placeholder="Search title, city or owner" class="ml-auto rounded-md border-gray-300 text-sm">
    </div>

    @if ($viewing)
        <div class="bg-white rounded-lg border border-gray-200 p-5 mb-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold">{{ $viewing->title }}</h2>
                    <p class="text-sm text-gray-500">{{ $viewing->property_type->label() }} · {{ $viewing->listing_type->label() }} · {{ $viewing->locationLabel() }}</p>
                </div>
                <button wire:click="closeView" class="text-sm text-gray-500 hover:underline">Close</button>
            </div>

            @if ($viewing->images->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6">
                    @foreach ($viewing->images as $image)
                        <a href="{{ $image->url() }}" target="_blank" rel="noopener"><img src="{{ $image->url() }}" alt="" class="h-24 w-full rounded object-cover"></a>
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-sm text-amber-700">This listing has no photos.</p>
            @endif

            <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-2 text-sm md:grid-cols-4">
                <div><dt class="text-gray-500">Price</dt><dd class="font-medium">{{ Money::format($viewing->price_minor, PublicSite::currency()) }}{{ $viewing->listing_type->value === 'rent' ? ' / month' : '' }}</dd></div>
                <div><dt class="text-gray-500">Living area</dt><dd class="font-medium">{{ $viewing->surface_m2 ? $viewing->surface_m2.' m²' : '—' }}</dd></div>
                <div><dt class="text-gray-500">Land area</dt><dd class="font-medium">{{ $viewing->land_area_m2 ? $viewing->land_area_m2.' m²' : '—' }}</dd></div>
                <div><dt class="text-gray-500">Bedrooms / bathrooms</dt><dd class="font-medium">{{ $viewing->bedrooms ?? '—' }} / {{ $viewing->bathrooms ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Owner</dt><dd class="font-medium">{{ $viewing->owner?->name }}</dd></div>
                <div><dt class="text-gray-500">Owner e-mail</dt><dd class="font-medium">{{ $viewing->owner?->email ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Owner phone</dt><dd class="font-medium">{{ $viewing->owner?->phone ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Address (private)</dt><dd class="font-medium">{{ $viewing->address ?? '—' }}</dd></div>
            </dl>
            <p class="mt-4 whitespace-pre-line text-sm text-gray-700">{{ $viewing->description }}</p>

            @if ($viewing->status === PropertyStatus::Rejected && $viewing->rejection_reason)
                <p class="mt-3 rounded bg-red-50 px-3 py-2 text-sm text-red-800">Rejection reason: {{ $viewing->rejection_reason }}</p>
            @endif
            @if ($viewing->reviewed_at)
                <p class="mt-2 text-xs text-gray-500">Last reviewed {{ $viewing->reviewed_at->format('Y-m-d H:i') }}{{ $viewing->reviewer ? ' by '.$viewing->reviewer->name : '' }}.</p>
            @endif

            @if ($rejectingId === $viewing->id)
                <form wire:submit="reject" class="mt-4 space-y-2">
                    <label class="block text-sm font-medium text-gray-700">Reason shown to the owner (optional)</label>
                    <textarea wire:model="reason" rows="3" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                    @error('reason') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white">Confirm rejection</button>
                        <button type="button" wire:click="closeView" class="rounded-md border border-gray-300 px-4 py-2 text-sm">Cancel</button>
                    </div>
                </form>
            @else
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($viewing->status !== PropertyStatus::Published)
                        <button wire:click="approve({{ $viewing->id }})" class="rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white">Approve and publish</button>
                    @endif
                    @if ($viewing->status !== PropertyStatus::Rejected)
                        <button wire:click="startReject({{ $viewing->id }})" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white">{{ $viewing->status === PropertyStatus::Published ? 'Unpublish (reject)' : 'Reject' }}</button>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Listing</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Owner</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Price</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Status</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">Inquiries</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($properties as $property)
                    <tr wire:key="property-{{ $property->id }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if ($property->images->first())<img src="{{ $property->images->first()->url() }}" alt="" class="h-10 w-14 rounded object-cover">@endif
                                <div>
                                    <div class="font-medium">{{ $property->title }} @if ($property->is_featured)<span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">Featured</span>@endif</div>
                                    <div class="text-xs text-gray-500">{{ $property->property_type->label() }} · {{ $property->listing_type->label() }} · {{ $property->city }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ $property->owner?->name }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ Money::format($property->price_minor, PublicSite::currency()) }}</td>
                        <td class="px-4 py-3">{{ $property->status->label() }}</td>
                        <td class="px-4 py-3">{{ $property->inquiries_count }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <button wire:click="view({{ $property->id }})" class="text-imperial-blue hover:underline">Review</button>
                            @if ($property->isPublished())
                                <button wire:click="toggleFeatured({{ $property->id }})" class="text-amber-700 hover:underline">{{ $property->is_featured ? 'Unfeature' : 'Feature' }}</button>
                            @endif
                            <button wire:click="delete({{ $property->id }})" wire:confirm="Delete this listing and its photos?" class="text-red-600 hover:underline">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No listings.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $properties->links() }}</div>
</div>
