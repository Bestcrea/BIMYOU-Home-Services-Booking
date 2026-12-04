@php
    $propertyStatus = $status instanceof \App\Enums\PropertyStatus ? $status : \App\Enums\PropertyStatus::from((string) $status);
    $propertyBadge = match ($propertyStatus) {
        \App\Enums\PropertyStatus::Published => 'bg-green-50 text-green-700 ring-green-600/20',
        \App\Enums\PropertyStatus::Pending => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        \App\Enums\PropertyStatus::Rejected => 'bg-red-50 text-red-700 ring-red-600/20',
        \App\Enums\PropertyStatus::Archived => 'bg-gray-100 text-gray-600 ring-gray-500/20',
    };
@endphp
<span class="inline-flex items-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $propertyBadge }}">{{ __($propertyStatus->label()) }}</span>
