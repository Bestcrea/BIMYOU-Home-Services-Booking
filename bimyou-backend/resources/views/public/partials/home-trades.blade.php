@php
    $tradeSlides = \App\Support\TradeArt::slides($categories);
    $tradePalette = [
        'painting' => ['#FFE6D5', '#FFC9A3', '#5A2A12'],
        'carpentry' => ['#F6E7CF', '#E4C092', '#4A2F14'],
        'ironwork' => ['#2B3445', '#475066', '#FFFFFF'],
        'aluminium' => ['#DCEBFA', '#B4D2F0', '#0E2A4A'],
        'plumbing' => ['#D9F0FF', '#9FD3F5', '#0B3556'],
        'electricity' => ['#1B2B6B', '#2B44A8', '#FFFFFF'],
        'cleaning' => ['#D7F7EE', '#A6E8D5', '#0C4A3B'],
        'plastering' => ['#EDEAF5', '#D2CBE8', '#2E2552'],
        'construction' => ['#FFF0D2', '#FFD58A', '#4F3300'],
        'realestate' => ['#E9EEFF', '#C3D2FF', '#021F94'],
    ];
    $tradeCopy = [
        'painting' => [__('Walls that look like you'), __('Verified painters and decorators: neat finishes, a clear quote, a clean site.')],
        'carpentry' => [__('Wood worked with precision'), __('Doors, wardrobes, kitchens and made-to-measure furniture by trusted carpenters.')],
        'ironwork' => [__('Wrought iron, strong and made to measure'), __('Gates, grilles, railings and metal structures welded by skilled ironworkers.')],
        'aluminium' => [__('Aluminium windows and shopfronts'), __('Installation and repair of aluminium joinery and glazing, with clean finishes.')],
        'plumbing' => [__('Leak, installation, quick repair'), __('Plumbers available fast to repair and install, with no surprises.')],
        'electricity' => [__('A safe, up-to-standard installation'), __('Certified electricians: panels, lighting, faults and compliance work.')],
        'cleaning' => [__('A spotless home'), __('Home, office and end-of-works cleaning by reliable teams.')],
        'plastering' => [__('Neat ceilings and partitions'), __('Plasterwork, false ceilings and smooth finishes by experienced plasterers.')],
        'construction' => [__('Build with the right experts'), __('Masons, contractors and engineers for structural work, renovation and extensions.')],
        'realestate' => [__('Land and houses for sale'), __('Browse listings and contact the advertiser directly.')],
    ];
@endphp
@if (count($tradeSlides) > 0)
@push('head')
    <style>
        @keyframes tw-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        .tw { background: #fff; }
        .tw-head { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 1rem; margin-bottom: 2rem; }
        .tw-ctrl { display: flex; gap: .5rem; }
        .tw-btn { display: inline-flex; align-items: center; justify-content: center; width: 2.75rem; height: 2.75rem; border-radius: 999px; border: 1px solid #D9E0F2; background: #fff; color: #0E1B3D; cursor: pointer; transition: background .2s, border-color .2s, transform .2s; }
        .tw-btn:hover { background: #F2F5FC; border-color: #C2A15E; transform: translateY(-1px); }
        .tw-btn:focus-visible { outline: 3px solid #C2A15E; outline-offset: 2px; }
        .tw-track { display: flex; gap: 1.25rem; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; padding: .5rem .25rem 1.5rem; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
        .tw-track::-webkit-scrollbar { display: none; }
        .tw-card { position: relative; flex: 0 0 min(92%, 34rem); scroll-snap-align: start; display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 15rem; padding: 1.75rem; border-radius: 2rem; background: linear-gradient(135deg, var(--ta), var(--tb)); color: var(--ti); box-shadow: 0 16px 40px rgba(20, 40, 100, .12); transition: transform .3s, box-shadow .3s; overflow: hidden; }
        .tw-card:hover { transform: translateY(-6px); box-shadow: 0 24px 50px rgba(20, 40, 100, .2); }
        .tw-card:focus-visible { outline: 3px solid #C2A15E; outline-offset: 3px; }
        .tw-blob { position: absolute; border-radius: 50%; pointer-events: none; animation: tw-float 8s ease-in-out infinite; }
        .tw-blob--a { width: 11rem; height: 11rem; top: -3rem; inset-inline-end: -2.5rem; background: color-mix(in srgb, var(--ti) 8%, transparent); }
        .tw-blob--b { width: 9rem; height: 9rem; bottom: -3.5rem; inset-inline-start: -2.5rem; background: rgba(255, 255, 255, .35); animation-delay: -3s; }
        .tw-copy { position: relative; display: flex; flex-direction: column; align-items: flex-start; gap: .55rem; min-width: 0; flex: 1; }
        .tw-tag { padding: .2rem .75rem; border-radius: 999px; background: color-mix(in srgb, var(--ti) 12%, transparent); font-size: .75rem; font-weight: 800; }
        .tw-art { position: relative; flex: none; filter: drop-shadow(0 12px 20px rgba(0, 0, 0, .2)); animation: tw-float 6s ease-in-out infinite; }
        .tw-name { font-size: 1.5rem; font-weight: 800; line-height: 1.2; }
        .tw-text { font-size: .95rem; line-height: 1.5; opacity: .85; }
        .tw-more { display: inline-flex; align-items: center; gap: .4rem; margin-top: .5rem; padding: .55rem 1.1rem; border-radius: 999px; background: #C2A15E; color: #0E1B3D; font-size: .9rem; font-weight: 800; }
        @media (min-width: 900px) { .tw-card { flex-basis: calc((100% - 1.25rem) / 2); } }
        @media (max-width: 520px) { .tw-card { flex-direction: column-reverse; align-items: flex-start; } .tw-art { align-self: flex-end; } }
        @media (prefers-reduced-motion: reduce) { .tw-track { scroll-behavior: auto; } .tw-card, .tw-btn { transition: none; } .tw-blob, .tw-art { animation: none; } }
    </style>
@endpush
<section class="pg-section tw" aria-labelledby="trades-title" aria-roledescription="carousel">
    <div class="pg-wrap">
        <div class="tw-head" data-reveal>
            <div>
                <span class="pg-eyebrow">{{ __('Our trades') }}</span>
                <h2 id="trades-title" class="pg-h2">{{ __('A pro for every trade') }}</h2>
                <p class="pg-lead">{{ __('Painting, carpentry, ironwork, aluminium, plumbing, electricity, cleaning, plastering and construction: pick a trade and meet verified pros.') }}</p>
            </div>
            <div class="tw-ctrl">
                <button type="button" class="tw-btn" data-tw-prev aria-label="{{ __('Previous trade') }}">
                    <span style="display:inline-flex;transform:scaleX(-1)">@include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-5 w-5', 'iconFlip' => true])</span>
                </button>
                <button type="button" class="tw-btn" data-tw-next aria-label="{{ __('Next trade') }}">
                    @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-5 w-5', 'iconFlip' => true])
                </button>
            </div>
        </div>
        <div class="tw-track" data-tw-track tabindex="0" aria-label="{{ __('Our trades') }}">
            @foreach ($tradeSlides as $slide)
                @php $p = $tradePalette[$slide['kind']] ?? $tradePalette['construction']; @endphp
                <a href="{{ $slide['category']->publicUrl() }}" class="tw-card" style="--ta: {{ $p[0] }}; --tb: {{ $p[1] }}; --ti: {{ $p[2] }}" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ count($tradeSlides) }}">
                    <span class="tw-blob tw-blob--a" aria-hidden="true"></span>
                    <span class="tw-blob tw-blob--b" aria-hidden="true"></span>
                    <div class="tw-copy">
                        <span class="tw-tag">{{ __($slide['category']->name) }}</span>
                        <span class="tw-name">{{ $tradeCopy[$slide['kind']][0] ?? __($slide['category']->name) }}</span>
                        <span class="tw-text">{{ $tradeCopy[$slide['kind']][1] ?? '' }}</span>
                        <span class="tw-more">{{ __('See the pros') }}
                            @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-4 w-4', 'iconFlip' => true])
                        </span>
                    </div>
                    <span class="tw-art">@include('public.partials.trade-art', ['kind' => $slide['kind'], 'artPx' => 144])</span>
                </a>
            @endforeach
        </div>
    </div>
</section>
<script>
(function () {
    var track = document.querySelector('[data-tw-track]');
    if (!track) return;
    var prev = document.querySelector('[data-tw-prev]');
    var next = document.querySelector('[data-tw-next]');
    var paused = false;
    function dir() { return getComputedStyle(track).direction === 'rtl' ? -1 : 1; }
    function step() { var card = track.querySelector('.tw-card'); return card ? card.getBoundingClientRect().width + 20 : 300; }
    function go(sign) {
        var max = track.scrollWidth - track.clientWidth;
        var pos = Math.abs(track.scrollLeft);
        if (sign > 0 && pos >= max - 4) { track.scrollTo({ left: 0 }); return; }
        if (sign < 0 && pos <= 4) { track.scrollTo({ left: dir() * max }); return; }
        track.scrollBy({ left: sign * dir() * step() });
    }
    if (prev) prev.addEventListener('click', function () { go(-1); });
    if (next) next.addEventListener('click', function () { go(1); });
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    ['mouseenter', 'focusin', 'touchstart'].forEach(function (e) { track.addEventListener(e, function () { paused = true; }, { passive: true }); });
    ['mouseleave', 'focusout', 'touchend'].forEach(function (e) { track.addEventListener(e, function () { paused = false; }, { passive: true }); });
    setInterval(function () { if (!paused && !document.hidden) go(1); }, 4200);
})();
</script>
@endif
