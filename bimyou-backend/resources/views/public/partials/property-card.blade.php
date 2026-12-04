{{-- Listing card. Expects $listing (Property with images loaded). Optional: $showStatus (owner view). --}}
@once
@push('head')
    <style>
        .pr-grid { display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 19rem), 1fr)); }
        .pr-card { display: flex; flex-direction: column; overflow: hidden; background: #fff; border: 1px solid #E3E8F3; border-radius: 1.5rem; box-shadow: 0 6px 20px rgba(20,40,100,.05); transition: transform .25s, box-shadow .25s, border-color .25s; }
        .pr-card:hover { transform: translateY(-4px); box-shadow: 0 18px 40px rgba(20,40,100,.12); border-color: #C2A15E; }
        .pr-media { position: relative; display: block; aspect-ratio: 16 / 11; background: linear-gradient(160deg, #F2F5FC, #DCE5FA); overflow: hidden; }
        .pr-media img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
        .pr-card:hover .pr-media img { transform: scale(1.05); }
        .pr-placeholder { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #9AA6C4; }
        .pr-badge { position: absolute; top: .75rem; inset-inline-start: .75rem; padding: .25rem .75rem; border-radius: 999px; font-size: .75rem; font-weight: 800; color: #fff; }
        .pr-badge.is-sale { background: #021F94; }
        .pr-badge.is-rent { background: #1E8E4E; }
        .pr-featured { position: absolute; top: .75rem; inset-inline-end: .75rem; padding: .25rem .75rem; border-radius: 999px; background: #C2A15E; color: #0E1B3D; font-size: .75rem; font-weight: 800; }
        .pr-body { display: flex; flex-direction: column; gap: .35rem; padding: 1.1rem 1.25rem 1.25rem; }
        .pr-type { font-size: .8rem; font-weight: 700; color: #8A6A1F; }
        .pr-title { font-size: 1.05rem; font-weight: 800; line-height: 1.35; color: #0E1B3D; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .pr-loc { display: inline-flex; align-items: center; gap: .3rem; font-size: .875rem; color: #6B7690; }
        .pr-price { margin-top: .35rem; font-size: 1.3rem; font-weight: 800; color: #021F94; }
        .pr-specs { display: flex; gap: 1rem; margin-top: .35rem; padding-top: .75rem; border-top: 1px solid #EEF1F7; font-size: .875rem; color: #6B7690; }
        .pr-specs > span { display: inline-flex; align-items: center; gap: .3rem; }
        @media (prefers-reduced-motion: reduce) { .pr-card, .pr-media img { transition: none; } }
    </style>
@endpush
@endonce
@php
    $cover = $listing->coverUrl();
    $isRent = $listing->listing_type === \App\Enums\PropertyListingType::Rent;
@endphp
<a href="{{ route('properties.show', $listing->slug) }}" class="pr-card group">
    <span class="pr-media">
        @if ($cover)
            <img src="{{ $cover }}" alt="{{ $listing->title }}" loading="lazy" width="640" height="440">
        @else
            <span class="pr-placeholder" aria-hidden="true">@include('public.partials.icon', ['icon' => 'building', 'iconSize' => 'h-12 w-12'])</span>
        @endif
        <span class="pr-badge {{ $isRent ? 'is-rent' : 'is-sale' }}">{{ __($listing->listing_type->label()) }}</span>
        @if ($listing->is_featured)
            <span class="pr-featured">{{ __('Featured') }}</span>
        @endif
    </span>
    <span class="pr-body">
        <span class="pr-type">{{ __($listing->property_type->label()) }}</span>
        <span class="pr-title">{{ $listing->title }}</span>
        <span class="pr-loc">@include('public.partials.icon', ['icon' => 'map-pin', 'iconSize' => 'h-4 w-4']) {{ $listing->locationLabel() }}</span>
        <span class="pr-price">{{ $listing->priceLabel() }}</span>
        <span class="pr-specs">
            @if ($listing->surface_m2)<span>@include('public.partials.icon', ['icon' => 'expand', 'iconSize' => 'h-4 w-4']) <bdi>{{ $listing->surface_m2 }}</bdi> {{ __('m²') }}</span>@endif
            @if (! $listing->surface_m2 && $listing->land_area_m2)<span>@include('public.partials.icon', ['icon' => 'expand', 'iconSize' => 'h-4 w-4']) <bdi>{{ number_format($listing->land_area_m2, 0, '.', ' ') }}</bdi> {{ __('m²') }}</span>@endif
            @if ($listing->bedrooms !== null)<span>@include('public.partials.icon', ['icon' => 'bed', 'iconSize' => 'h-4 w-4']) <bdi>{{ $listing->bedrooms }}</bdi></span>@endif
        </span>
    </span>
</a>
