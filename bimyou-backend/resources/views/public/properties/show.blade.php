@extends('layouts.public')

@section('title', $property->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($property->description), 155))
@if ($property->coverUrl())
    @section('og_image', $property->coverUrl())
@endif
@unless ($property->isPublished())
    @section('robots', 'noindex,nofollow')
@endunless

@push('head')
    <style>
        .ps-grid { display: grid; gap: 2rem; }
        @media (min-width: 1024px) { .ps-grid { grid-template-columns: minmax(0, 1fr) 24rem; align-items: start; } .ps-aside { position: sticky; top: 6rem; } }
        .ps-main-img { position: relative; aspect-ratio: 16 / 10; overflow: hidden; border-radius: 1.5rem; background: linear-gradient(160deg, #F2F5FC, #DCE5FA); border: 1px solid #E3E8F3; }
        .ps-main-img img { width: 100%; height: 100%; object-fit: cover; }
        .ps-thumbs { display: flex; gap: .6rem; margin-top: .75rem; overflow-x: auto; padding-bottom: .25rem; }
        .ps-thumb { flex: none; width: 5.5rem; height: 4rem; padding: 0; overflow: hidden; border: 2px solid transparent; border-radius: .75rem; background: #EEF1F7; cursor: pointer; opacity: .8; transition: opacity .2s, border-color .2s; }
        .ps-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .ps-thumb:hover, .ps-thumb.is-on { opacity: 1; border-color: #C2A15E; }
        .ps-facts { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 10rem), 1fr)); }
        .ps-fact { display: flex; align-items: center; gap: .7rem; padding: .85rem 1rem; background: #F5F6FA; border-radius: 1rem; }
        .ps-fact svg { flex: none; color: #8A6A1F; }
        .ps-fact small { display: block; font-size: .75rem; color: #6B7690; }
        .ps-fact strong { display: block; font-size: .95rem; color: #0E1B3D; }
        .ps-price { font-size: 2rem; line-height: 1.15; font-weight: 800; color: #021F94; }
        .ps-map { width: 100%; height: 18rem; border: 0; border-radius: 1.25rem; }
        .ps-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: .4rem; padding: .3rem; background: #F1F4FA; border-radius: 1rem; }
        .ps-tabs label { cursor: pointer; }
        .ps-tabs input { position: absolute; opacity: 0; pointer-events: none; }
        .ps-tabs span { display: block; padding: .55rem .5rem; border-radius: .8rem; text-align: center; font-size: .875rem; font-weight: 700; color: #6B7690; transition: background .2s, color .2s; }
        .ps-tabs input:checked + span { background: #fff; color: #021F94; box-shadow: 0 2px 8px rgba(20,40,100,.12); }
        .ps-tabs input:focus-visible + span { outline: 2px solid #021F94; outline-offset: 2px; }
        .hp-field { position: absolute; inset-inline-start: -9999px; width: 1px; height: 1px; overflow: hidden; }
    </style>
@endpush

@section('content')
@php
    $images = $property->images;
    $isRent = $property->listing_type === \App\Enums\PropertyListingType::Rent;
    $facts = array_filter([
        ['icon' => 'building', 'label' => __('Property type'), 'value' => __($property->property_type->label())],
        ['icon' => 'tag', 'label' => __('Offer'), 'value' => __($property->listing_type->label())],
        $property->surface_m2 ? ['icon' => 'expand', 'label' => __('Living area'), 'value' => $property->surface_m2.' '.__('m²')] : null,
        $property->land_area_m2 ? ['icon' => 'expand', 'label' => __('Land area'), 'value' => number_format($property->land_area_m2, 0, '.', ' ').' '.__('m²')] : null,
        $property->bedrooms !== null ? ['icon' => 'bed', 'label' => __('Bedrooms'), 'value' => (string) $property->bedrooms] : null,
        $property->bathrooms !== null ? ['icon' => 'check-circle', 'label' => __('Bathrooms'), 'value' => (string) $property->bathrooms] : null,
        $property->floor !== null ? ['icon' => 'home', 'label' => __('Floor'), 'value' => (string) $property->floor] : null,
        $property->year_built ? ['icon' => 'clock', 'label' => __('Year built'), 'value' => (string) $property->year_built] : null,
    ]);
    $hasMap = $property->lat !== null && $property->lng !== null;
    $inquiryType = old('type', 'message');
@endphp
@include('public.partials.page-header', ['pageTitle' => $property->title, 'pageSubtitle' => $property->locationLabel()])

<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <nav class="mb-6 text-sm text-bimyon-muted" aria-label="{{ __('Breadcrumb') }}">
        <a href="{{ route('properties.index') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Real estate') }}</a>
        <span aria-hidden="true">/</span>
        <span>{{ $property->title }}</span>
    </nav>

    @unless ($property->isPublished())
        <div role="status" class="mb-6 rounded-[14px] border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-bold">{{ __('Only you can see this listing.') }} — {{ __($property->status->label()) }}</p>
            @if ($property->rejection_reason)<p class="mt-1">{{ $property->rejection_reason }}</p>@endif
            <a href="{{ route('provider.properties.index') }}" class="mt-2 inline-block font-bold underline">{{ __('My properties') }}</a>
        </div>
    @endunless

    <div class="ps-grid">
        <div class="min-w-0 space-y-8">
            <section aria-label="{{ __('Photos') }}">
                <div class="ps-main-img">
                    @if ($images->isNotEmpty())
                        <img id="ps-main" src="{{ $images->first()->url() }}" alt="{{ $property->title }}" width="1280" height="800">
                    @else
                        <span class="flex h-full w-full items-center justify-center text-[#9AA6C4]" aria-hidden="true">@include('public.partials.icon', ['icon' => 'building', 'iconSize' => 'h-20 w-20'])</span>
                    @endif
                </div>
                @if ($images->count() > 1)
                    <div class="ps-thumbs">
                        @foreach ($images as $image)
                            <button type="button" class="ps-thumb {{ $loop->first ? 'is-on' : '' }}" data-src="{{ $image->url() }}" aria-label="{{ __('Photo :number', ['number' => $loop->iteration]) }}">
                                <img src="{{ $image->url() }}" alt="" loading="lazy" width="88" height="64">
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card p-6" aria-labelledby="facts-title">
                <h2 id="facts-title" class="mb-4 text-xl font-bold text-bimyon-ink">{{ __('Key facts') }}</h2>
                <div class="ps-facts">
                    @foreach ($facts as $fact)
                        <div class="ps-fact">
                            @include('public.partials.icon', ['icon' => $fact['icon'], 'iconSize' => 'h-6 w-6'])
                            <div><small>{{ $fact['label'] }}</small><strong><bdi>{{ $fact['value'] }}</bdi></strong></div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card p-6" aria-labelledby="desc-title">
                <h2 id="desc-title" class="mb-3 text-xl font-bold text-bimyon-ink">{{ __('Description') }}</h2>
                <div class="whitespace-pre-line leading-relaxed text-bimyon-muted">{{ $property->description }}</div>
            </section>

            @if (count($amenities) > 0)
                <section class="card p-6" aria-labelledby="amenities-title">
                    <h2 id="amenities-title" class="mb-3 text-xl font-bold text-bimyon-ink">{{ __('Amenities') }}</h2>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($amenities as $amenity)
                            <li class="chip">{{ __($amenity->label()) }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="card p-6" aria-labelledby="loc-title">
                <h2 id="loc-title" class="mb-3 text-xl font-bold text-bimyon-ink">{{ __('Location') }}</h2>
                <p class="mb-4 inline-flex items-center gap-1.5 text-bimyon-muted">@include('public.partials.icon', ['icon' => 'map-pin', 'iconSize' => 'h-5 w-5']) {{ $property->locationLabel() }}</p>
                @if ($hasMap)
                    @php
                        $lat = (float) $property->lat; $lng = (float) $property->lng;
                        $bbox = implode('%2C', [round($lng - 0.008, 6), round($lat - 0.005, 6), round($lng + 0.008, 6), round($lat + 0.005, 6)]);
                    @endphp
                    <iframe class="ps-map" title="{{ __('Map of :place', ['place' => $property->locationLabel()]) }}" loading="lazy" referrerpolicy="no-referrer"
                        src="https://www.openstreetmap.org/export/embed.html?bbox={{ $bbox }}&amp;layer=mapnik&amp;marker={{ $lat }}%2C{{ $lng }}"></iframe>
                    <p class="mt-2 text-sm"><a class="font-bold text-imperial-blue hover:underline" target="_blank" rel="noopener noreferrer" href="https://www.openstreetmap.org/?mlat={{ $lat }}&amp;mlon={{ $lng }}#map=16/{{ $lat }}/{{ $lng }}">{{ __('Open the larger map') }}</a></p>
                @endif
            </section>
        </div>

        <aside class="ps-aside space-y-6">
            <div class="card p-6">
                <span class="chip">{{ __($property->listing_type->label()) }}</span>
                <p class="ps-price mt-3">{{ $property->priceLabel() }}</p>
                <p class="mt-3 text-sm text-bimyon-muted">
                    {{ __('Published by :name', ['name' => \App\Support\PublicSite::shortName($property->owner?->name)]) }}
                    @if ($ownerProfile)
                        · <a href="{{ route('professionals.show', $property->user_id) }}" class="font-bold text-imperial-blue hover:underline">{{ __('View profile') }}</a>
                    @endif
                </p>
                @if ($property->published_at)
                    <p class="mt-1 text-sm text-bimyon-muted">{{ __('Published on :date', ['date' => $property->published_at->translatedFormat('j F Y')]) }}</p>
                @endif
                @php $agentProfile = $property->owner?->agentProfile; @endphp
                @if ($agentProfile?->agency_name)
                    <p class="mt-1 text-sm text-bimyon-muted">{{ __('Agency') }}: <b>{{ $agentProfile->agency_name }}</b></p>
                @endif
                @if (! $isOwner && $property->isPublished())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @auth
                            <a href="{{ route('dash.chat.start', $property->user_id) }}" class="btn btn-sm btn-outline">{{ __('Send a message') }}</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-sm btn-outline">{{ __('Sign in to send a message') }}</a>
                        @endauth
                        @if ($agentProfile?->whatsapp)
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $agentProfile->whatsapp) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline"><span dir="ltr">WhatsApp</span></a>
                        @endif
                    </div>
                @endif
            </div>

            @if ($isOwner)
                <div class="card p-6">
                    <p class="font-bold text-bimyon-ink">{{ __('This is your listing.') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('provider.properties.edit', $property->id) }}" class="btn btn-sm btn-outline">{{ __('Edit') }}</a>
                        <a href="{{ route('provider.properties.inquiries') }}" class="btn btn-sm btn-outline">{{ __('Inquiries') }}</a>
                    </div>
                </div>
            @elseif ($property->isPublished())
                <div class="card p-6" id="contact">
                    <h2 class="mb-4 text-xl font-bold text-bimyon-ink">{{ __('Contact the owner') }}</h2>
                    @include('public.partials.form-errors')
                    <form data-once method="POST" action="{{ route('properties.inquiries.store', $property->slug) }}" class="space-y-4" id="inquiry-form">
                        @csrf
                        <div class="ps-tabs" role="radiogroup" aria-label="{{ __('Request type') }}">
                            @foreach ($inquiryTypes as $type)
                                <label>
                                    <input type="radio" name="type" value="{{ $type->value }}" @checked($inquiryType === $type->value)>
                                    <span>{{ __($type->label()) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div>
                            <label for="iq-name" class="field-label">{{ __('Full name') }}</label>
                            <input type="text" name="name" id="iq-name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="120" autocomplete="name" class="field">
                        </div>
                        <div>
                            <label for="iq-email" class="field-label">{{ __('Email') }}</label>
                            <input type="email" name="email" id="iq-email" value="{{ old('email', auth()->user()?->email) }}" maxlength="190" autocomplete="email" dir="ltr" class="field text-start">
                        </div>
                        <div>
                            <label for="iq-phone" class="field-label">{{ __('Phone') }}</label>
                            <input type="tel" name="phone" id="iq-phone" value="{{ old('phone', auth()->user()?->phone) }}" maxlength="40" autocomplete="tel" inputmode="tel" dir="ltr" class="field text-start">
                        </div>
                        <div id="iq-visit" @if ($inquiryType !== 'visit') hidden @endif>
                            <label for="iq-when" class="field-label">{{ __('Preferred visit date') }}</label>
                            <input type="datetime-local" name="preferred_at" id="iq-when" value="{{ old('preferred_at') }}" dir="ltr" class="field text-start">
                        </div>
                        <div>
                            <label for="iq-message" class="field-label">{{ __('Message') }}</label>
                            <textarea name="message" id="iq-message" rows="4" required minlength="10" maxlength="2000" class="field">{{ old('message', __('Hello, I am interested in this property. Is it still available?')) }}</textarea>
                        </div>
                        <div class="hp-field" aria-hidden="true">
                            <label for="iq-website">Website</label>
                            <input type="text" name="website" id="iq-website" tabindex="-1" autocomplete="off">
                        </div>
                        <button type="submit" class="btn btn-lg btn-gold w-full">{{ __('Send') }}</button>
                        <p class="text-xs text-bimyon-muted">{{ __('Your details are only shared with the owner of this listing.') }}</p>
                    </form>
                </div>
            @endif
        </aside>
    </div>

    @if ($related->isNotEmpty())
        <section class="mt-14" aria-labelledby="related-title">
            <h2 id="related-title" class="section-title mb-6">{{ __('Similar listings in :city', ['city' => __($property->city)]) }}</h2>
            <div class="pr-grid">
                @foreach ($related as $listing)
                    @include('public.partials.property-card', ['listing' => $listing])
                @endforeach
            </div>
        </section>
    @endif
</div>

<script>
(function () {
    var main = document.getElementById('ps-main');
    document.querySelectorAll('.ps-thumb').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (main) main.src = btn.getAttribute('data-src');
            document.querySelectorAll('.ps-thumb').forEach(function (b) { b.classList.remove('is-on'); });
            btn.classList.add('is-on');
        });
    });
    var visit = document.getElementById('iq-visit');
    document.querySelectorAll('#inquiry-form input[name="type"]').forEach(function (radio) {
        radio.addEventListener('change', function () { if (visit) visit.hidden = radio.value !== 'visit' || !radio.checked; });
    });
    @if ($errors->any())
    var box = document.getElementById('contact');
    if (box && box.scrollIntoView) box.scrollIntoView({ block: 'start' });
    @endif
})();
</script>
@include('public.partials.submit-guard')
@endsection
