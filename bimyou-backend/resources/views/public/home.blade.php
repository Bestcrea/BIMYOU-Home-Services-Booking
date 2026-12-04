@extends('layouts.public')

@section('title', __('Trusted tradespeople, booked in minutes'))
@section('meta_description', __('BIMYON connects you with verified tradespeople in your city. Book plumbers, electricians, painters and more with confidence.'))

@push('head')
@php
    $organizationJsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'BIMYON',
        'url' => route('home'),
        'logo' => asset('images/logo_full.png'),
        'email' => config('bimyou.support_email') ?: null,
    ], fn ($value) => $value !== null);
@endphp
    <script type="application/ld+json">{!! json_encode($organizationJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
    <style>
        .hero { background: #fff; background-image: radial-gradient(60rem 30rem at 85% 0%, #F1F4FC 0%, rgba(255,255,255,0) 70%); overflow: hidden; }
        .hero-grid { display: grid; gap: 2.5rem; align-items: center; padding-top: 3.5rem; padding-bottom: 0; }
        .hero-copy { padding-bottom: 1rem; }
        @media (min-width: 768px) { .hero-grid { grid-template-columns: 1fr 1fr; padding-top: 4rem; } .hero-copy { padding-bottom: 4rem; } }
        .hero-search { display: flex; align-items: center; gap: .75rem; margin-top: 2rem; max-width: 36rem; padding: .5rem .5rem .5rem 1.1rem; background: #fff; border: 1px solid #E3E8F3; border-radius: 1.1rem; box-shadow: 0 10px 30px rgba(20,40,100,.08); color: #6B7690; }
        [dir="rtl"] .hero-search { padding: .5rem 1.1rem .5rem .5rem; }
        .hero-search:focus-within { border-color: #C2A15E; box-shadow: 0 10px 30px rgba(20,40,100,.12), 0 0 0 3px rgba(194,161,94,.25); }
        .hero-search input { flex: 1 1 auto; min-width: 0; border: 0; outline: 0; background: transparent; box-shadow: none; padding: .7rem 0; font-size: 1rem; color: #0E1B3D; }
        .hero-search input:focus { box-shadow: none; outline: 0; }
        .hero-search input::placeholder { color: #8791A8; opacity: 1; }
        .hero-chip { display: inline-block; padding: .35rem .9rem; border-radius: 999px; background: #F1F4FA; color: #0E1B3D; font-size: .875rem; font-weight: 600; transition: background .2s, transform .2s; }
        .hero-chip:hover { background: #E4EAF8; transform: translateY(-1px); }

        .hero-visual { position: relative; width: 100%; max-width: 40rem; margin-inline: auto; aspect-ratio: 1389 / 1000; align-self: end; }
        .hero-arch { position: absolute; bottom: 0; inset-inline: 7%; height: 92%; border-radius: 999px 999px 0 0; background: linear-gradient(180deg, #DCE5FA 0%, #C7D4F4 100%); }
        .hero-arch::before { content: ""; position: absolute; inset: 7% 8% 0; border-radius: 999px 999px 0 0; background: linear-gradient(180deg, rgba(255,255,255,.55), rgba(255,255,255,0)); }
        .hero-photo { position: absolute; bottom: 0; inset-inline: 0; width: 100%; height: auto; }

        .hero-badge { position: absolute; display: flex; align-items: center; gap: .6rem; padding: .55rem .9rem .55rem .55rem; background: #fff; border: 1px solid #E8ECF5; border-radius: 1rem; box-shadow: 0 12px 28px rgba(20,40,100,.14); font-size: .875rem; font-weight: 700; color: #0E1B3D; white-space: nowrap; animation: hero-float 5s ease-in-out infinite; animation-delay: var(--f, 0s); }
        [dir="rtl"] .hero-badge { padding: .55rem .55rem .55rem .9rem; }
        .hero-badge-icon { display: inline-flex; width: 2rem; height: 2rem; align-items: center; justify-content: center; border-radius: 999px; }
        .hero-badge--a { top: 6%; inset-inline-end: 0; }
        .hero-badge--b { top: 38%; inset-inline-start: -2%; }
        .hero-badge--c { bottom: 14%; inset-inline-end: 1%; }
        @media (max-width: 480px) { .hero-badge { font-size: .75rem; } .hero-badge--b { inset-inline-start: 0; } }

        .hero-anim { opacity: 0; transform: translateY(18px); animation: hero-in .7s cubic-bezier(.2,.7,.2,1) forwards; animation-delay: var(--d, 0ms); }
        @keyframes hero-in { to { opacity: 1; transform: none; } }
        @keyframes hero-float { 0%, 100% { translate: 0 0; } 50% { translate: 0 -10px; } }
        @media (prefers-reduced-motion: reduce) { .hero-anim { opacity: 1; transform: none; animation: none; } .hero-badge { animation: none; } }
    </style>
@endpush

@section('content')
@php
    $trustItems = [
        ['icon' => 'shield-check', 'title' => __('Verified professionals'), 'text' => __("A professional's identity is verified before they accept jobs."), 'href' => route('services.index')],
        ['icon' => 'lock', 'title' => __('Secure payments'), 'text' => __('You pay through the app once the job is completed.'), 'href' => route('faq')],
        ['icon' => 'star', 'title' => __('Trusted reviews'), 'text' => __('Our professionals are rated by our customers.'), 'href' => route('services.index')],
        ['icon' => 'chat', 'title' => __('Booking and changes'), 'text' => __('Manage your bookings directly in the app.'), 'href' => route('how-it-works')],
    ];
    $steps = [
        ['title' => __('Find a verified pro'), 'text' => __('Browse by category and location. Every tradesperson is identity-checked before they can accept jobs.')],
        ['title' => __('Book and message'), 'text' => __('Describe your job, pick a time, and chat with your pro directly through the app.')],
        ['title' => __('Pay securely'), 'text' => __('Once the professional marks the job as completed, you pay securely in the app.')],
        ['title' => __('Leave a review'), 'text' => __('Rate your experience to help other homeowners find great tradespeople.')],
    ];
@endphp

@php
    $heroWords = $categories->pluck('name')->filter()->take(8)->map(fn ($name) => __($name))->values();
    $heroChips = $categories->take(4);
@endphp
<section class="hero">
    <div class="hero-grid mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="hero-copy">
            <h1 class="hero-anim text-4xl font-bold leading-snug text-bimyon-ink md:text-5xl" style="--d: 0ms">{{ __('Trusted tradespeople, booked in minutes') }}</h1>
            <p class="hero-anim mt-5 max-w-xl text-lg text-bimyon-muted" style="--d: 120ms">{{ __('BIMYON connects you with verified professionals. Pricing is transparent, payments are secure and profiles are visible.') }}</p>

            <form action="{{ route('services.index') }}" method="get" role="search" class="hero-anim hero-search" style="--d: 240ms">
                <label for="hero-q" class="sr-only">{{ __('Search services') }}</label>
                @include('public.partials.icon', ['icon' => 'search', 'iconSize' => 'h-5 w-5'])
                <input id="hero-q" name="q" type="search" maxlength="80" autocomplete="off"
                       placeholder="{{ $heroWords->first() ?? __('Search services') }}"
                       data-hero-words='@json($heroWords, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE)'>
                <button type="submit" class="btn btn-gold">{{ __('Search') }}</button>
            </form>

            @if ($heroChips->isNotEmpty())
                <div class="hero-anim mt-5 flex flex-wrap items-center gap-2" style="--d: 360ms">
                    <span class="text-sm font-bold text-bimyon-ink">{{ __('Popular services') }}</span>
                    @foreach ($heroChips as $chip)
                        <a href="{{ $chip->publicUrl() }}" class="hero-chip">{{ __($chip->name) }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="hero-visual hero-anim" style="--d: 200ms">
            <div class="hero-arch" aria-hidden="true"></div>
            <picture>
                <source srcset="{{ asset('images/team-bimyon.webp') }}" type="image/webp">
                <img src="{{ asset('images/team-bimyon.png') }}" alt="{{ __('BIMYON team of building trades professionals') }}" width="1389" height="796" fetchpriority="high" decoding="async" class="hero-photo">
            </picture>
            <div class="hero-badge hero-badge--a" style="--f: 0s">
                <span class="hero-badge-icon" style="background:#E8F6EE;color:#1E8E4E">@include('public.partials.icon', ['icon' => 'shield-check', 'iconSize' => 'h-5 w-5'])</span>
                <span>{{ __('Verified professionals') }}</span>
            </div>
            <div class="hero-badge hero-badge--b" style="--f: 1.2s">
                <span class="hero-badge-icon" style="background:#FFF6DD;color:#8A6A1F">@include('public.partials.icon', ['icon' => 'star', 'iconSize' => 'h-5 w-5'])</span>
                <span>{{ __('Trusted reviews') }}</span>
            </div>
            <div class="hero-badge hero-badge--c" style="--f: 2.2s">
                <span class="hero-badge-icon" style="background:#E8EEFB;color:#1B3A8C">@include('public.partials.icon', ['icon' => 'lock', 'iconSize' => 'h-5 w-5'])</span>
                <span>{{ __('Secure payments') }}</span>
            </div>
        </div>
    </div>
</section>
<script>
(function () {
    var input = document.getElementById('hero-q');
    if (!input) return;
    var words;
    try { words = JSON.parse(input.getAttribute('data-hero-words') || '[]'); } catch (e) { words = []; }
    if (!words.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var w = 0, c = 0, deleting = false, timer;
    function tick() {
        if (document.activeElement === input || input.value) { timer = setTimeout(tick, 600); return; }
        var word = words[w];
        c += deleting ? -1 : 1;
        input.placeholder = word.slice(0, c) + (c % 2 === 0 || c === word.length ? ' |' : ' ');
        var delay = deleting ? 45 : 95;
        if (!deleting && c === word.length) { deleting = true; delay = 1400; }
        else if (deleting && c === 0) { deleting = false; w = (w + 1) % words.length; delay = 350; }
        timer = setTimeout(tick, delay);
    }
    tick();
})();
</script>

<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 md:py-20 lg:px-8" aria-labelledby="verified-title">
    <h2 id="verified-title" class="section-title mb-8 text-center md:mb-10">{{ __('Verified professionals') }}</h2>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($trustItems as $item)
            <a href="{{ $item['href'] }}" class="card group flex flex-col gap-4 p-6 transition hover:-translate-y-0.5 hover:shadow-lg">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-bimyon-gold-soft text-bimyon-gold-text">
                    @include('public.partials.icon', ['icon' => $item['icon'], 'iconSize' => 'h-6 w-6'])
                </span>
                <div class="flex-1">
                    <p class="text-lg font-bold text-bimyon-ink">{{ $item['title'] }}</p>
                    <p class="mt-1.5 text-sm leading-relaxed text-bimyon-muted">{{ $item['text'] }}</p>
                </div>
                <span class="inline-flex items-center gap-1 text-sm font-bold text-imperial-blue">
                    <span class="group-hover:underline">{{ __('Learn more') }}</span>
                    @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-4 w-4', 'iconFlip' => true])
                </span>
            </a>
        @endforeach
    </div>
</section>

@if ($categories->isNotEmpty())
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-end justify-between gap-4">
            <h2 class="section-title">{{ __('Popular services') }}</h2>
            <a href="{{ route('services.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-bold text-imperial-blue hover:underline">
                {{ __('All categories') }}
                @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-4 w-4', 'iconFlip' => true])
            </a>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($categories as $category)
                <a href="{{ $category->publicUrl() }}" class="card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:border-bimyon-gold">
                    @include('public.partials.trade-art', ['kind' => \App\Support\TradeArt::kindFor((string) $category->slug), 'artPx' => 48])
                    <span class="min-w-0 flex-1">
                        <span class="line-clamp-2 block font-bold text-bimyon-ink">{{ __($category->name) }}</span>
                        @if ($category->children->isNotEmpty())
                            <span class="mt-0.5 block text-sm text-bimyon-muted">{{ __('Specialisms: :count', ['count' => $category->children->count()]) }}</span>
                        @endif
                    </span>
                    <span class="shrink-0 text-bimyon-gold">
                        @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-5 w-5', 'iconFlip' => true])
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endif

@include('public.partials.home-trades', ['categories' => $categories])

@php
    $hiwTitle = __('How it works');
    $hiwWords = preg_split('/\s+/u', trim($hiwTitle)) ?: [$hiwTitle];
    $hiwAccent = array_pop($hiwWords);
    $hiwLead = implode(' ', $hiwWords);
    $hiwIcons = ['search', 'chat', 'card', 'star'];
@endphp
@php
    $fpPhoto = file_exists(public_path('images/section-pro.jpg')) ? asset('images/section-pro.jpg') : null;
    $fpWords = $categories->pluck('name')->filter()->take(3)->map(fn ($name) => __($name))->implode(', ');
    $fpPoints = [
        ['icon' => 'card', 'text' => __('See the price.')],
        ['icon' => 'clock', 'text' => __('Book a time.')],
        ['icon' => 'lock', 'text' => __('Pay in the app.')],
    ];
@endphp
@push('head')
    <style>
        .fp { background: #F5F6FA; padding: 4rem 0; overflow: hidden; }
        .fp-grid { display: grid; gap: 2.5rem; align-items: center; }
        @media (min-width: 900px) { .fp-grid { grid-template-columns: 1fr 1fr; gap: 4rem; } }
        .fp-media { position: relative; padding-inline-start: 1.75rem; }
        .fp-media::before { content: ""; position: absolute; inset-inline-start: 0; top: 3.5rem; bottom: -1rem; width: 7rem; background: #0E1B3D; border-radius: 1.75rem 0 0 1.75rem; }
        [dir="rtl"] .fp-media::before { border-radius: 0 1.75rem 1.75rem 0; }
        .fp-frame { position: relative; border-radius: 1.75rem; overflow: hidden; aspect-ratio: 1 / 1.05; background: linear-gradient(160deg, #F2F5FC 0%, #DCE5FA 100%); box-shadow: 0 20px 50px rgba(20,40,100,.12); }
        .fp-frame img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center 20%; }
        .fp-frame:not(.is-cutout) { aspect-ratio: 612 / 690; background: #F3EEE6; }
        .fp-frame:not(.is-cutout) img { object-position: center; }
        .fp-frame.is-cutout img { object-fit: contain; object-position: center bottom; }
        .fp-label { color: #8A6A1F; font-weight: 800; font-size: 1.15rem; }
        .fp-points { display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; margin-top: 1rem; color: #0E1B3D; font-weight: 500; }
        .fp-points li { display: inline-flex; align-items: center; gap: .5rem; }
        .fp-points svg { color: #021F94; }
        .fp-title { margin-top: 1.5rem; font-size: 2.1rem; line-height: 1.2; font-weight: 800; color: #0E1B3D; }
        @media (min-width: 768px) { .fp-title { font-size: 2.7rem; } }
        .fp-text { margin-top: 1.25rem; max-width: 34rem; font-size: 1.1rem; line-height: 1.7; color: #6B7690; }
        .fp-list { margin-top: 1.5rem; font-weight: 600; color: #0E1B3D; }
        .fp-cta { display: inline-flex; align-items: center; gap: .25rem; margin-top: 2rem; }
        .fp-cta .btn { margin: 0; }
        .fp-arrow { display: inline-flex; width: 3.25rem; height: 3.25rem; align-items: center; justify-content: center; border-radius: 999px; background: #C2A15E; color: #0E1B3D; transition: transform .25s; }
        [dir="rtl"] .fp-arrow svg { transform: scaleX(-1); }
        .fp-cta:hover .fp-arrow { transform: translateX(4px); }
        [dir="rtl"] .fp-cta:hover .fp-arrow { transform: translateX(-4px); }
        @media (prefers-reduced-motion: reduce) { .fp-arrow { transition: none; } }
    </style>
@endpush
<section class="fp" aria-labelledby="fp-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="fp-grid">
            <div class="fp-media">
                <div class="fp-frame {{ $fpPhoto ? '' : 'is-cutout' }}">
                    @if ($fpPhoto)
                        <img src="{{ $fpPhoto }}" alt="{{ __('A BIMYON professional at work') }}" width="612" height="690" loading="lazy" decoding="async">
                    @else
                        <picture>
                            <source srcset="{{ asset('images/team-bimyon.webp') }}" type="image/webp">
                            <img src="{{ asset('images/team-bimyon.png') }}" alt="{{ __('BIMYON team of building trades professionals') }}" width="1389" height="796" loading="lazy" decoding="async">
                        </picture>
                    @endif
                </div>
            </div>
            <div>
                <p class="fp-label">{{ __('Transparent pricing') }}</p>
                <ul class="fp-points">
                    @foreach ($fpPoints as $point)
                        <li>@include('public.partials.icon', ['icon' => $point['icon'], 'iconSize' => 'h-5 w-5']) {{ $point['text'] }}</li>
                    @endforeach
                </ul>
                <h2 id="fp-title" class="fp-title">{{ __('Looking to book a service at a clear price?') }}</h2>
                <p class="fp-text">{{ __('Browse our services and book with confidence: prices are shown and payment is secured in the app.') }}</p>
                @if ($fpWords !== '')
                    <p class="fp-list">{{ $fpWords }}, {{ __('and more…') }}</p>
                @endif
                <a href="{{ route('services.index') }}" class="fp-cta" aria-label="{{ __('Browse services') }}">
                    <span class="btn btn-lg btn-gold">{{ __('Browse services') }}</span>
                    <span class="fp-arrow" aria-hidden="true">@include('public.partials.icon', ['icon' => 'arrow', 'iconSize' => 'h-5 w-5'])</span>
                </a>
            </div>
        </div>
    </div>
</section>
@push('head')
    <style>
        .hiw { background: #fff; padding: 4rem 0; }
        .hiw-title { text-align: center; font-size: 2rem; line-height: 1.2; font-weight: 800; color: #0E1B3D; }
        @media (min-width: 768px) { .hiw-title { font-size: 2.6rem; } }
        .hiw-accent { color: #021F94; text-decoration: underline; text-decoration-color: #C2A15E; text-decoration-thickness: 4px; text-underline-offset: 6px; }
        .hiw-sub { margin-top: .9rem; text-align: center; color: #6B7690; font-size: 1.05rem; }
        .hiw-tabs { display: grid; grid-template-columns: repeat(2, 1fr); gap: .25rem; margin-top: 2.5rem; }
        @media (min-width: 768px) { .hiw-tabs { grid-template-columns: repeat(4, 1fr); } }
        .hiw-tab { position: relative; display: flex; align-items: center; justify-content: center; gap: .75rem; padding: 1rem .5rem 1.15rem; background: transparent; border: 0; cursor: pointer; font: inherit; font-weight: 700; color: #0E1B3D; text-align: start; }
        @media (min-width: 1100px) { .hiw-tab { white-space: nowrap; } }
        @media (min-width: 768px) and (max-width: 1099px) { .hiw-tab { gap: .5rem; padding-inline: .25rem; font-size: .875rem; } .hiw-tab-icon { width: 2.25rem; height: 2.25rem; } }
        .hiw-tab-icon { display: inline-flex; flex: none; width: 2.75rem; height: 2.75rem; align-items: center; justify-content: center; border-radius: .85rem; background: #EEF1F7; color: #0E1B3D; transition: background .25s, color .25s; }
        .hiw-tab.is-active .hiw-tab-icon, .hiw-tab:hover .hiw-tab-icon { background: #FBF3E3; color: #8A6A1F; }
        .hiw-tab:focus-visible { outline: 3px solid rgba(194,161,94,.5); outline-offset: 2px; border-radius: .75rem; }
        .hiw-track { position: absolute; inset-inline: 0; bottom: 0; height: 4px; background: #E3E8F3; overflow: hidden; border-radius: 2px; }
        .hiw-bar { display: block; width: 0; height: 100%; background: #C2A15E; }
        .hiw-tab.is-active .hiw-bar { animation: hiw-fill 7s linear forwards; }
        .hiw.is-paused .hiw-bar { animation-play-state: paused; }
        @keyframes hiw-fill { from { width: 0; } to { width: 100%; } }
        .hiw-panel { display: grid; gap: 2rem; align-items: center; margin-top: 2.5rem; animation: hiw-fade .5s ease both; }
        .hiw-panel[hidden] { display: none; }
        @media (min-width: 768px) { .hiw-panel { grid-template-columns: 1fr 1fr; gap: 3rem; } }
        @keyframes hiw-fade { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        .hiw-copy h3 { font-size: 1.9rem; line-height: 1.2; font-weight: 800; color: #0E1B3D; }
        .hiw-copy p { margin-top: 1rem; max-width: 30rem; font-size: 1.1rem; line-height: 1.7; color: #6B7690; }
        .hiw-art { border-radius: 2rem; background: #FBF3E3; padding: 1.5rem; aspect-ratio: 640 / 394; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .hiw-svg { display: block; width: 100%; height: 100%; }
        @media (max-width: 767px) { .hiw-copy { text-align: center; } .hiw-copy p { margin-inline: auto; } .hiw-tab { flex-direction: column; gap: .5rem; text-align: center; font-size: .85rem; } }
        @media (prefers-reduced-motion: reduce) { .hiw-tab.is-active .hiw-bar { animation: none; width: 100%; } .hiw-panel { animation: none; } }
    </style>
@endpush
<section class="hiw" aria-labelledby="hiw-title" data-hiw>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 id="hiw-title" class="hiw-title">{{ $hiwLead }} <span class="hiw-accent">{{ $hiwAccent }}</span></h2>
        <p class="hiw-sub">{{ __('Four simple steps, from your search to your review.') }}</p>

        <div class="hiw-tabs" role="tablist" aria-label="{{ $hiwTitle }}">
            @foreach ($steps as $i => $step)
                <button type="button" role="tab" id="hiw-tab-{{ $i }}" aria-controls="hiw-panel-{{ $i }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}" class="hiw-tab {{ $i === 0 ? 'is-active' : '' }}">
                    <span class="hiw-tab-icon">@include('public.partials.icon', ['icon' => $hiwIcons[$i] ?? 'check', 'iconSize' => 'h-6 w-6'])</span>
                    <span>{{ $step['title'] }}</span>
                    <span class="hiw-track" aria-hidden="true"><span class="hiw-bar"></span></span>
                </button>
            @endforeach
        </div>

        @foreach ($steps as $i => $step)
            <div id="hiw-panel-{{ $i }}" role="tabpanel" aria-labelledby="hiw-tab-{{ $i }}" class="hiw-panel" @if ($i !== 0) hidden @endif>
                <div class="hiw-copy">
                    <h3>{{ $step['title'] }}</h3>
                    <p>{{ $step['text'] }}</p>
                    <a href="{{ $i === 0 ? route('services.index') : route('register.client') }}" class="btn btn-lg btn-gold mt-8">{{ $i === 0 ? __('Browse services') : __('Get started free') }}</a>
                </div>
                <div class="hiw-art">
                    @include('public.partials.how-it-works-art', ['n' => $i + 1, 'label' => $step['title']])
                </div>
            </div>
        @endforeach

        <p class="mt-10 text-center">
            <a href="{{ route('faq') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Read the FAQ') }}</a>
        </p>
    </div>
</section>
<script>
(function () {
    var root = document.querySelector('[data-hiw]');
    if (!root) return;
    var tabs = [].slice.call(root.querySelectorAll('[role="tab"]'));
    var panels = tabs.map(function (t) { return document.getElementById(t.getAttribute('aria-controls')); });
    var current = 0;
    function show(n, focus) {
        current = (n + tabs.length) % tabs.length;
        tabs.forEach(function (t, k) {
            var on = k === current;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            t.classList.toggle('is-active', on);
            panels[k].hidden = !on;
        });
        var bar = tabs[current].querySelector('.hiw-bar');
        bar.style.animation = 'none'; void bar.offsetWidth; bar.style.animation = '';
        if (focus) tabs[current].focus();
    }
    tabs.forEach(function (t, k) {
        t.addEventListener('click', function () { show(k); });
        t.addEventListener('keydown', function (e) {
            var rtl = document.documentElement.dir === 'rtl';
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                var forward = (e.key === 'ArrowRight') !== rtl;
                show(current + (forward ? 1 : -1), true);
            }
        });
        t.querySelector('.hiw-bar').addEventListener('animationend', function () { if (k === current) show(current + 1); });
    });
    root.addEventListener('mouseenter', function () { root.classList.add('is-paused'); });
    root.addEventListener('mouseleave', function () { root.classList.remove('is-paused'); });
    if ('IntersectionObserver' in window) {
        root.classList.add('is-paused');
        new IntersectionObserver(function (entries) {
            entries.forEach(function (en) { root.classList.toggle('is-paused', !en.isIntersecting); });
        }, { threshold: 0.35 }).observe(root);
    }
})();
</script>

@include('public.partials.home-properties', ['properties' => $properties])
@include('public.partials.home-why')
@include('public.partials.home-trust')
@include('public.partials.home-process')
@include('public.partials.home-plans', ['plans' => $plans])
@include('public.partials.home-stats', ['stats' => $stats])
@include('public.partials.home-cities', ['cityCards' => $cityCards])
@include('public.partials.home-faq', ['faqItems' => $faqItems, 'faqTotal' => $faqTotal])
@include('public.partials.home-pros')
@include('public.partials.home-app')
@endsection
