@extends('layouts.public')

@section('title', __('Real estate'))
@section('meta_description', __('Browse properties and land for sale or rent in Morocco, published by BIMYON professionals.'))
@if ($isFiltered)
    @section('robots', 'noindex,follow')
@endif

@push('head')
    <style>
        .pr-filter { display: grid; gap: .75rem; padding: 1.25rem; background: #fff; border: 1px solid #E3E8F3; border-radius: 1.5rem; box-shadow: 0 10px 30px rgba(20,40,100,.06); grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr)); align-items: end; }
    </style>
@endpush

@section('content')
@php
    $sortOptions = [
        'newest' => __('Newest'),
        'price_asc' => __('Price: low to high'),
        'price_desc' => __('Price: high to low'),
        'surface_desc' => __('Largest area'),
    ];
@endphp
@include('public.partials.page-header', ['pageTitle' => __('Real estate'), 'pageSubtitle' => __('Properties and land for sale or rent, published by BIMYON professionals.')])
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <form method="GET" action="{{ route('properties.index') }}" class="pr-filter" role="search" aria-label="{{ __('Search properties') }}">
        <div style="grid-column: 1 / -1">
            <label for="q" class="field-label">{{ __('Search') }}</label>
            <input type="search" name="q" id="q" value="{{ $input['q'] }}" maxlength="60" placeholder="{{ __('City, district or keyword') }}" class="field">
        </div>
        <div>
            <label for="listing_type" class="field-label">{{ __('Offer') }}</label>
            <select name="listing_type" id="listing_type" class="field">
                <option value="">{{ __('All') }}</option>
                @foreach ($listingTypes as $type)
                    <option value="{{ $type->value }}" @selected($input['listing_type'] === $type->value)>{{ __($type->label()) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="property_type" class="field-label">{{ __('Property type') }}</label>
            <select name="property_type" id="property_type" class="field">
                <option value="">{{ __('All') }}</option>
                @foreach ($propertyTypes as $type)
                    <option value="{{ $type->value }}" @selected($input['property_type'] === $type->value)>{{ __($type->label()) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="city" class="field-label">{{ __('City') }}</label>
            <select name="city" id="city" class="field">
                <option value="">{{ __('All cities') }}</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected(mb_strtolower($input['city']) === mb_strtolower($city))>{{ __($city) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="min_price" class="field-label">{{ __('Min price') }}</label>
            <input type="number" name="min_price" id="min_price" value="{{ $input['min_price'] }}" min="0" inputmode="numeric" dir="ltr" class="field text-start">
        </div>
        <div>
            <label for="max_price" class="field-label">{{ __('Max price') }}</label>
            <input type="number" name="max_price" id="max_price" value="{{ $input['max_price'] }}" min="0" inputmode="numeric" dir="ltr" class="field text-start">
        </div>
        <div>
            <label for="bedrooms" class="field-label">{{ __('Bedrooms (min)') }}</label>
            <input type="number" name="bedrooms" id="bedrooms" value="{{ $input['bedrooms'] }}" min="0" max="50" inputmode="numeric" dir="ltr" class="field text-start">
        </div>
        <div>
            <label for="min_surface" class="field-label">{{ __('Min area (m²)') }}</label>
            <input type="number" name="min_surface" id="min_surface" value="{{ $input['min_surface'] }}" min="0" inputmode="numeric" dir="ltr" class="field text-start">
        </div>
        <div>
            <label for="sort" class="field-label">{{ __('Sort by') }}</label>
            <select name="sort" id="sort" class="field">
                @foreach ($sortOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($input['sort'] ?: 'newest') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-gold flex-1">{{ __('Search') }}</button>
            @if ($isFiltered)
                <a href="{{ route('properties.index') }}" class="btn btn-outline">{{ __('Reset') }}</a>
            @endif
        </div>
    </form>

    <div class="mb-6 mt-8 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-bimyon-muted" role="status">{{ __('Listings: :count', ['count' => $listings->total()]) }}</p>
        @if (auth()->check() && auth()->user()->isTradesperson())
            <a href="{{ route('provider.properties.create') }}" class="btn btn-sm btn-primary">{{ __('Publish a property') }}</a>
        @else
            <a href="{{ route('become-a-pro') }}" class="btn btn-sm btn-outline">{{ __('Are you a professional? Publish your properties') }}</a>
        @endif
    </div>

    @if ($listings->isEmpty())
        <div class="card p-8 text-center">
            <p class="text-lg font-bold text-bimyon-ink">{{ __('No properties match your search.') }}</p>
            <p class="mt-2 text-bimyon-muted">{{ __('Try removing a filter or searching another city.') }}</p>
        </div>
    @else
        <div class="pr-grid">
            @foreach ($listings as $listing)
                @include('public.partials.property-card', ['listing' => $listing])
            @endforeach
        </div>
        {{ $listings->links('public.partials.pagination') }}
    @endif
</div>
@endsection
