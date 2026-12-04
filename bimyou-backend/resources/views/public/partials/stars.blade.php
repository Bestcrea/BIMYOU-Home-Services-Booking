@php
    $starValue = max(0, min(5, (float) ($rating ?? 0)));
    $starFilled = (int) round($starValue);
@endphp
<span class="inline-flex items-center {{ $starClass ?? 'text-base' }}" role="img" aria-label="{{ __(':rating out of 5', ['rating' => number_format($starValue, 1)]) }}">
    @for ($i = 1; $i <= 5; $i++)
        <span aria-hidden="true" class="{{ $i <= $starFilled ? 'text-bimyon-gold' : 'text-bimyon-line' }}">★</span>
    @endfor
</span>
