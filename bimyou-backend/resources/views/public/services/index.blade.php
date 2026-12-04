@extends('layouts.public')

@section('title', __('Services'))
@section('meta_description', __('Browse all BIMYON service categories — plumbers, electricians, painters, engineers and more.'))
@if ($search !== '' || $city !== '' || $selectedCategory)
    @section('robots', 'noindex,follow')
@endif

@push('head')
<style>
    .sv { --sv-gold: #C2A15E; --sv-ink: #0E1B3D; --sv-line: #D9E0F2; --sv-soft: #F2F5FC; --sv-blue: #021F94; }
    .sv-sec { margin-top: 3rem; }
    .sv-sec:first-of-type { margin-top: 0; }
    .sv-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
    .sv-head h2 { margin: 0; font-size: 1.6rem; font-weight: 800; color: var(--sv-ink); line-height: 1.2; }
    .sv-head p { margin: .3rem 0 0; color: #5B6785; }
    .sv-ctrl { display: flex; gap: .5rem; }
    .sv-btn { display: inline-flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 999px; border: 1px solid var(--sv-line); background: #fff; color: var(--sv-ink); cursor: pointer; transition: background .2s, border-color .2s, transform .2s; }
    .sv-btn:hover { background: var(--sv-soft); border-color: var(--sv-gold); transform: translateY(-1px); }
    .sv-btn:focus-visible { outline: 3px solid var(--sv-gold); outline-offset: 2px; }
    .sv-btn svg { width: 1.25rem; height: 1.25rem; }
    [dir=rtl] .sv-btn svg { transform: scaleX(-1); }
    .sv-track { display: flex; gap: 1rem; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; padding: .4rem .25rem 1.25rem; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
    .sv-track::-webkit-scrollbar { display: none; }
    /* Category icons */
    .sv-cat { flex: 0 0 8.5rem; scroll-snap-align: start; display: flex; flex-direction: column; align-items: center; gap: .7rem; padding: 1.1rem .6rem; border: 1px solid var(--sv-line); border-radius: 1.4rem; background: #fff; text-align: center; text-decoration: none; color: var(--sv-ink); transition: transform .2s, border-color .2s, box-shadow .2s; }
    .sv-cat:hover { transform: translateY(-4px); border-color: var(--sv-gold); box-shadow: 0 14px 30px rgba(20, 40, 100, .12); }
    .sv-cat:focus-visible { outline: 3px solid var(--sv-gold); outline-offset: 2px; }
    .sv-cat-ic { display: inline-flex; align-items: center; justify-content: center; width: 4rem; height: 4rem; border-radius: 50%; background: linear-gradient(135deg, #EEF2FF, #DCE6FF); color: var(--sv-blue); }
    .sv-cat-ic svg { width: 1.9rem; height: 1.9rem; }
    .sv-cat b { font-size: .88rem; line-height: 1.3; font-weight: 800; }
    /* Service cards */
    .sv-card { flex: 0 0 min(82%, 18rem); scroll-snap-align: start; display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--sv-line); border-radius: 1.4rem; background: #fff; text-decoration: none; color: var(--sv-ink); transition: transform .2s, border-color .2s, box-shadow .2s; }
    .sv-card:hover { transform: translateY(-4px); border-color: var(--sv-gold); box-shadow: 0 18px 36px rgba(20, 40, 100, .14); }
    .sv-card:focus-visible { outline: 3px solid var(--sv-gold); outline-offset: 2px; }
    .sv-cover { position: relative; display: block; width: 100%; aspect-ratio: 16 / 10; background: linear-gradient(135deg, #E8EEFF, #C9D7FF); }
    .sv-cover img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .sv-cover-ph { display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; color: var(--sv-blue); opacity: .75; }
    .sv-cover-ph svg { width: 3.2rem; height: 3.2rem; }
    .sv-tag { position: absolute; top: .6rem; inset-inline-start: .6rem; padding: .2rem .65rem; border-radius: 999px; background: rgba(255, 255, 255, .92); font-size: .72rem; font-weight: 800; color: var(--sv-ink); }
    .sv-body { display: flex; flex: 1; flex-direction: column; gap: .45rem; padding: 1rem 1.1rem 1.2rem; }
    .sv-title { margin: 0; font-size: 1.05rem; font-weight: 800; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .sv-city { display: inline-flex; align-items: center; gap: .35rem; color: #5B6785; font-size: .85rem; }
    .sv-city svg { width: 1rem; height: 1rem; flex: none; }
    .sv-price { margin-top: auto; padding-top: .4rem; font-size: 1.05rem; font-weight: 800; color: var(--sv-blue); }
    .sv-by { color: #5B6785; font-size: .82rem; }
    .sv-filters { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; margin-bottom: 1rem; }
    .sv-filters select { min-height: 2.75rem; padding: .5rem 2rem .5rem .9rem; border: 1px solid var(--sv-line); border-radius: .85rem; background: #fff; font: inherit; color: var(--sv-ink); }
    .sv-empty { padding: 1.5rem; border: 1px dashed var(--sv-line); border-radius: 1.2rem; color: #5B6785; text-align: center; }
    /* Real estate */
    .sv-re { display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem; padding: 1.5rem; border-radius: 1.8rem; background: linear-gradient(135deg, #E9EEFF, #C3D2FF); color: #021F94; }
    .sv-re-ic { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 4.5rem; height: 4.5rem; border-radius: 50%; background: #fff; }
    .sv-re-ic svg { width: 2.2rem; height: 2.2rem; }
    .sv-re-body { flex: 1 1 18rem; min-width: 0; }
    .sv-re h2 { margin: 0; font-size: 1.5rem; font-weight: 800; }
    .sv-re p { margin: .3rem 0 .8rem; color: #1B2F7A; }
    .sv-re-types { display: flex; flex-wrap: wrap; gap: .4rem; }
    .sv-re-types a { padding: .3rem .8rem; border-radius: 999px; background: rgba(255, 255, 255, .75); color: #021F94; font-size: .85rem; font-weight: 700; text-decoration: none; }
    .sv-re-types a:hover { background: #fff; }
    .sv-re-cta { display: inline-flex; align-items: center; padding: .7rem 1.3rem; border-radius: 999px; background: var(--sv-gold); color: var(--sv-ink); font-weight: 800; text-decoration: none; }
    @media (prefers-reduced-motion: reduce) { .sv-track { scroll-behavior: auto; } .sv-cat, .sv-card, .sv-btn { transition: none; } }
</style>
@endpush

@section('content')
@php
    use App\Support\CategoryIcon;
    use App\Support\PublicSite;
    $chev = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>';
    $pin = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-5.5 7-11a7 7 0 0 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>';
    $showRealEstate = $realEstate && ($search === '' || str_contains(mb_strtolower($realEstate->name.' '.__($realEstate->name)), mb_strtolower($search)));
@endphp
@include('public.partials.page-header', ['pageTitle' => __('All services'), 'pageSubtitle' => __('Find verified professionals by category.')])
<div class="sv mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <form method="GET" action="{{ route('services.index') }}" role="search" class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-center">
        <label for="service-search" class="sr-only">{{ __('Search services') }}</label>
        <input id="service-search" type="search" name="q" value="{{ $search }}" maxlength="60" autocomplete="off" placeholder="{{ __('Search services') }}" class="field sm:max-w-md">
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
            @if ($search !== '')
                <a href="{{ route('services.index') }}" class="btn btn-outline">{{ __('Clear search') }}</a>
            @endif
        </div>
    </form>

    @if ($search !== '')
        <p class="mb-6 text-sm text-bimyon-muted" role="status">{{ __('Results for: :term', ['term' => $search]) }}</p>
    @endif

    {{-- Categories (slider of icons) --}}
    <section class="sv-sec" aria-labelledby="sv-cat-title" data-sv-slider>
        <div class="sv-head">
            <div>
                <h2 id="sv-cat-title">{{ __('Categories') }}</h2>
                <p>{{ __('Pick a trade to meet the verified professionals who practise it.') }}</p>
            </div>
            @if ($categories->isNotEmpty())
                <div class="sv-ctrl">
                    <button type="button" class="sv-btn" data-sv-prev aria-label="{{ __('Previous') }}"><span style="display:inline-flex;transform:scaleX(-1)">{!! $chev !!}</span></button>
                    <button type="button" class="sv-btn" data-sv-next aria-label="{{ __('Next') }}">{!! $chev !!}</button>
                </div>
            @endif
        </div>
        @if ($categories->isEmpty())
            <div class="sv-empty">
                @if ($search !== '')
                    {{ __('No categories match your search.') }}
                    <a href="{{ route('services.index') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Show all services') }}</a>
                @else
                    {{ __('No service categories are available yet.') }}
                @endif
            </div>
        @else
            <div class="sv-track" data-sv-track tabindex="0" aria-label="{{ __('Categories') }}">
                @foreach ($categories as $category)
                    <a href="{{ $category->publicUrl() }}" class="sv-cat">
                        <span class="sv-cat-ic">{!! CategoryIcon::forCategory($category) !!}</span>
                        <b>{{ __($category->name) }}</b>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Services published by the professionals (slider of cards) --}}
    <section class="sv-sec" id="services" aria-labelledby="sv-svc-title" data-sv-slider>
        <div class="sv-head">
            <div>
                <h2 id="sv-svc-title">{{ __('Services') }}</h2>
                <p>{{ __('Services published by our verified professionals, with their price and city.') }}</p>
            </div>
            @if ($services->isNotEmpty())
                <div class="sv-ctrl">
                    <button type="button" class="sv-btn" data-sv-prev aria-label="{{ __('Previous') }}"><span style="display:inline-flex;transform:scaleX(-1)">{!! $chev !!}</span></button>
                    <button type="button" class="sv-btn" data-sv-next aria-label="{{ __('Next') }}">{!! $chev !!}</button>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('services.index') }}#services" class="sv-filters">
            @if ($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
            @if ($selectedCategory)<input type="hidden" name="category" value="{{ $selectedCategory->slug }}">@endif
            <label for="sv-city" class="sr-only">{{ __('City') }}</label>
            <select id="sv-city" name="city" onchange="this.form.submit()">
                <option value="">{{ __('All cities') }}</option>
                @foreach (PublicSite::cities() as $c)<option value="{{ $c }}" @selected($city === $c)>{{ __($c) }}</option>@endforeach
            </select>
            <noscript><button type="submit" class="btn btn-outline btn-sm">{{ __('Filter') }}</button></noscript>
            @if ($selectedCategory)
                <span class="chip">{{ __($selectedCategory->name) }}</span>
            @endif
            @if ($city !== '' || $selectedCategory)
                <a href="{{ route('services.index', array_filter(['q' => $search]) ) }}#services" class="btn btn-outline btn-sm">{{ __('Reset') }}</a>
            @endif
            <span class="text-sm text-bimyon-muted">{{ __(':count service(s)', ['count' => $servicesTotal]) }}</span>
        </form>

        @if ($services->isEmpty())
            <div class="sv-empty">{{ __('No service has been published yet for this selection.') }}</div>
        @else
            <div class="sv-track" data-sv-track tabindex="0" aria-label="{{ __('Services') }}">
                @foreach ($services as $svc)
                    @php
                        $cover = $svc->coverUrl();
                        $owner = $svc->tradesperson?->user;
                        $cityName = $svc->displayCity();
                    @endphp
                    @if ($owner)
                        <a href="{{ route('professionals.show', $owner) }}" class="sv-card">
                            <span class="sv-cover">
                                @if ($cover)
                                    <img src="{{ $cover }}" alt="" loading="lazy">
                                @else
                                    <span class="sv-cover-ph">{!! $svc->category ? CategoryIcon::forCategory($svc->category) : '' !!}</span>
                                @endif
                                @if ($svc->category)<span class="sv-tag">{{ __($svc->category->name) }}</span>@endif
                            </span>
                            <span class="sv-body">
                                <h3 class="sv-title" dir="auto">{{ $svc->displayTitle() }}</h3>
                                <span class="sv-by" dir="auto">{{ $owner->name }}</span>
                                @if ($cityName !== '')<span class="sv-city">{!! $pin !!}{{ __($cityName) }}</span>@endif
                                <span class="sv-price">{{ PublicSite::priceLabel($svc->price_type, (int) $svc->base_price, true) }}</span>
                            </span>
                        </a>
                    @endif
                @endforeach
            </div>
        @endif
    </section>

    {{-- Real estate: a sector of its own, apart from the trades --}}
    @if ($showRealEstate)
        <section class="sv-sec" aria-labelledby="sv-re-title">
            <div class="sv-re">
                <span class="sv-re-ic">{!! CategoryIcon::svg('realestate') !!}</span>
                <div class="sv-re-body">
                    <h2 id="sv-re-title">{{ __($realEstate->name) }}</h2>
                    <p>{{ __('Browse listings and contact the advertiser directly.') }}</p>
                    @if ($realEstate->children->isNotEmpty())
                        <div class="sv-re-types">
                            @foreach ($realEstate->children as $type)
                                <a href="{{ $type->publicUrl() }}">{{ __($type->name) }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <a href="{{ $realEstate->publicUrl() }}" class="sv-re-cta">{{ __('See the listings') }}</a>
            </div>
        </section>
    @endif
</div>

<script>
(function () {
    document.querySelectorAll('[data-sv-slider]').forEach(function (box) {
        var track = box.querySelector('[data-sv-track]');
        if (!track) { return; }
        var prev = box.querySelector('[data-sv-prev]');
        var next = box.querySelector('[data-sv-next]');
        function rtl() { return getComputedStyle(track).direction === 'rtl' ? -1 : 1; }
        function step() { var first = track.firstElementChild; return first ? first.getBoundingClientRect().width * 2 + 32 : 300; }
        function go(sign) {
            var max = track.scrollWidth - track.clientWidth;
            var pos = Math.abs(track.scrollLeft);
            if (sign > 0 && pos >= max - 4) { track.scrollTo({ left: 0 }); return; }
            if (sign < 0 && pos <= 4) { track.scrollTo({ left: rtl() * max }); return; }
            track.scrollBy({ left: sign * rtl() * step() });
        }
        if (prev) { prev.addEventListener('click', function () { go(-1); }); }
        if (next) { next.addEventListener('click', function () { go(1); }); }
    });
})();
</script>
@endsection
