@php
    $badgeValue = (string) ($bookingStatus ?? '');
    $badgeLabel = match ($badgeValue) {
        'pending' => __('Pending'),
        'accepted' => __('Accepted'),
        'in_progress' => __('In progress'),
        'completed' => __('Completed'),
        'cancelled' => __('Cancelled'),
        'disputed' => __('Disputed'),
        default => ucfirst(str_replace('_', ' ', $badgeValue)),
    };
    $badgeClasses = match ($badgeValue) {
        'completed' => 'bg-green-50 text-green-700 ring-green-600/20',
        'cancelled' => 'bg-gray-100 text-gray-600 ring-gray-500/20',
        'disputed' => 'bg-red-50 text-red-700 ring-red-600/20',
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        default => 'bg-imperial-blue/10 text-imperial-blue ring-imperial-blue/20',
    };
@endphp
<span class="inline-flex items-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset {{ $badgeClasses }}">{{ $badgeLabel }}</span>
