@php
    // Pin positions (viewBox 0 0 450 462) from real coordinates: Tangier (north) to Lagouira (south).
    // Label side: 'e' = text after the pin, 'w' = text before it, 's' = text below it.
    $mapPins = [
        'Tangier' => [311.5, 26.0, 'w'],
        'Tetouan' => [322.1, 31.6, 'e'],
        'Rabat' => [285.8, 75.0, 'w'],
        'Casablanca' => [267.3, 87.6, 'w'],
        'Fes' => [331.3, 74.8, 'e'],
        'Meknes' => [317.7, 78.7, 's'],
        'Marrakech' => [256.9, 142.0, 'e'],
        'Agadir' => [217.6, 175.6, 'w'],
    ];
    $mapMarks = [
        'Laayoune' => [128.6, 267.4, 'w'],
        'Dakhla' => [60.3, 364.6, 'w'],
        'Lagouira' => [33.4, 441.6, 'e'],
    ];
    $labelAttrs = function (string $side): string {
        return match ($side) {
            'w' => 'x="-9" y="3.5" text-anchor="end"',
            's' => 'x="0" y="16" text-anchor="middle"',
            default => 'x="9" y="3.5" text-anchor="start"',
        };
    };
@endphp
@once
@push('head')
    <style>
        .cm-band { padding: 4.5rem 0; background: linear-gradient(180deg, #fff 0%, #F5F6FA 100%); }
        .cm-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 2.5rem; align-items: center; margin-top: 2.5rem; }
        .cm-stage { position: relative; max-width: 30rem; width: 100%; margin-inline: auto; padding: 1rem; border-radius: 2rem; background: linear-gradient(160deg, #EAF3FF, #D5E6FA); border: 1px solid #C9DBF2; box-shadow: 0 20px 50px rgba(20, 40, 100, .12); direction: ltr; }
        .cm-svg { display: block; width: 100%; height: auto; }
        .cm-land { fill: #FBF3E1; stroke: #021F94; stroke-width: 1.4; stroke-linejoin: round; filter: drop-shadow(0 6px 8px rgba(2, 31, 148, .18)); }
        .cm-sea-label { font-size: 9px; font-style: italic; letter-spacing: .12em; fill: #6F8FB8; }
        .cm-halo { fill: none; stroke: #fff; stroke-opacity: .85; stroke-width: 6; stroke-linecap: round; }
        .cm-route { fill: none; stroke: #B07F24; stroke-width: 2.6; stroke-linecap: round; stroke-dasharray: 2 7; animation: cm-flow 1.4s linear infinite; }
        .cm-runner { fill: #021F94; stroke: #fff; stroke-width: 2; }
        .cm-pin { cursor: pointer; outline: none; }
        .cm-pin .cm-dot { fill: #C2A15E; stroke: #fff; stroke-width: 2; transition: fill .2s, transform .2s; transform-box: fill-box; transform-origin: center; }
        .cm-pin .cm-ring { fill: #C2A15E; fill-opacity: .35; transform-box: fill-box; transform-origin: center; animation: cm-pulse 2.4s ease-out infinite; }
        .cm-pin text, .cm-mark text { font-size: 11px; font-weight: 800; fill: #0E1B3D; paint-order: stroke; stroke: #FBF3E1; stroke-width: 3px; stroke-linejoin: round; }
        .cm-pin:hover .cm-dot, .cm-pin:focus-visible .cm-dot, .cm-pin.is-on .cm-dot { fill: #021F94; transform: scale(1.5); }
        .cm-pin:focus-visible text, .cm-pin.is-on text { fill: #021F94; }
        .cm-mark circle { fill: #fff; stroke: #021F94; stroke-width: 2; }
        .cm-mark text { font-weight: 700; fill: #3A4A78; }
        .cm-legend { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; margin-top: .75rem; padding-inline: .5rem; font-size: .8rem; font-weight: 700; color: #3A4A78; direction: inherit; }
        .cm-legend span { display: inline-flex; align-items: center; gap: .4rem; }
        .cm-legend i { display: inline-block; flex: none; }
        .cm-key-pin { width: .8rem; height: .8rem; border-radius: 50%; background: #C2A15E; border: 2px solid #fff; box-shadow: 0 0 0 1px #C2A15E; }
        .cm-key-mark { width: .8rem; height: .8rem; border-radius: 50%; background: #fff; border: 2px solid #021F94; }
        .cm-key-line { width: 1.4rem; border-top: 3px dotted #C2A15E; }
        .cm-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .85rem; }
        .cm-item { display: flex; flex-direction: column; gap: .7rem; padding: 1rem 1.1rem; background: #fff; border: 1px solid #E3E8F3; border-radius: 1.25rem; box-shadow: 0 4px 14px rgba(20, 40, 100, .05); transition: transform .25s, box-shadow .25s, border-color .25s; }
        .cm-item:hover, .cm-item.is-on { transform: translateY(-3px); border-color: #C2A15E; box-shadow: 0 14px 30px rgba(20, 40, 100, .12); }
        .cm-item-top { display: flex; align-items: center; gap: .65rem; }
        .cm-item-pin { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 2.2rem; height: 2.2rem; border-radius: 50%; background: #FBF3E3; color: #8A6A1F; }
        .cm-item-pin svg { width: 1.2rem; height: 1.2rem; }
        .cm-item-name { display: block; font-size: 1.05rem; font-weight: 800; color: #0E1B3D; line-height: 1.2; }
        .cm-item-region { display: block; margin-top: .1rem; font-size: .78rem; color: #6B7690; line-height: 1.3; }
        .cm-links { display: flex; flex-wrap: wrap; gap: .4rem; }
        .cm-link { display: inline-flex; align-items: center; padding: .3rem .75rem; border-radius: 999px; background: #F2F5FC; font-size: .8rem; font-weight: 700; color: #021F94; transition: background .2s; }
        .cm-link:hover { background: #FBF3E3; }
        .cm-pill { display: inline-flex; align-items: center; gap: .5rem; margin-top: 1.1rem; padding: .55rem 1.1rem; border-radius: 999px; background: #0E1B3D; color: #fff; font-size: .85rem; font-weight: 800; }
        .cm-pill b { color: #E8C878; }
        @keyframes cm-flow { to { stroke-dashoffset: -18; } }
        @keyframes cm-pulse { 0% { transform: scale(.6); opacity: .9; } 100% { transform: scale(3.2); opacity: 0; } }
        @media (max-width: 880px) { .cm-grid { grid-template-columns: minmax(0, 1fr); } .cm-band { padding: 3.25rem 0; } }
        @media (max-width: 420px) { .cm-list { grid-template-columns: minmax(0, 1fr); } }
        @media (prefers-reduced-motion: reduce) { .cm-route, .cm-ring { animation: none; } .cm-runner { display: none; } .cm-item, .cm-pin .cm-dot { transition: none; } }
    </style>
@endpush
@endonce
<section class="cm-band" aria-labelledby="cities-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('Coverage') }}</span>
            <h2 id="cities-title" class="pg-h2">{{ __('From Tangier to Lagouira') }}</h2>
            <p class="pg-lead">{{ __('Pick a city on the map to see services and real estate nearby.') }}</p>
        </div>
        <div class="cm-grid">
            <div data-reveal>
                <div class="cm-stage">
                    <svg class="cm-svg" viewBox="0 0 450 462" role="img" aria-label="{{ __('Map of Morocco from Tangier to Lagouira') }}" xmlns="http://www.w3.org/2000/svg">
                        <text class="cm-sea-label" x="14" y="215">{{ __('Atlantic Ocean') }}</text>
                        <text class="cm-sea-label" x="446" y="14" text-anchor="end">{{ __('Mediterranean Sea') }}</text>
                        <path class="cm-land" d="M32.2 443.6 L36.3 414.4 L39.7 407.1 L42.4 403.9 L46.6 402.2 L50.4 395.0 L51.8 388.2 L54.3 385.1 L55.1 382.8 L54.1 380.9 L64.5 361.5 L64.0 360.3 L59.8 364.8 L61.8 360.0 L69.6 353.6 L79.4 342.2 L83.1 340.2 L86.4 335.4 L87.6 331.2 L87.9 321.4 L89.1 316.3 L95.9 301.7 L97.1 295.0 L98.5 292.5 L104.6 288.0 L110.0 285.9 L119.3 279.0 L129.2 253.2 L132.5 250.1 L134.8 246.0 L138.6 244.2 L146.6 243.3 L158.5 240.0 L169.3 234.9 L172.3 232.9 L180.9 223.6 L195.6 213.8 L202.7 205.0 L214.0 188.8 L215.9 184.5 L217.0 177.8 L216.3 175.1 L213.3 170.7 L211.3 169.6 L210.7 167.5 L211.8 163.9 L212.4 147.7 L215.7 139.7 L223.8 129.2 L225.3 124.8 L226.3 115.6 L236.4 105.8 L244.4 96.5 L249.7 93.1 L267.9 85.7 L284.3 76.5 L287.9 71.9 L297.8 53.9 L308.4 25.6 L315.9 24.4 L321.5 21.6 L324.4 22.3 L323.0 23.6 L323.0 26.8 L328.7 34.5 L335.3 39.7 L340.5 41.8 L347.8 43.1 L363.6 39.8 L366.2 41.2 L371.0 41.7 L375.6 40.9 L379.2 38.7 L381.4 36.2 L381.9 38.8 L384.7 44.0 L400.0 44.7 L402.2 48.4 L410.5 54.5 L409.2 58.6 L412.0 62.5 L410.6 65.4 L412.7 70.7 L412.5 81.7 L414.6 87.7 L413.4 94.7 L416.6 101.5 L417.6 107.0 L419.0 109.6 L427.4 116.1 L428.6 118.5 L424.2 122.2 L423.7 124.0 L424.6 128.6 L394.4 128.0 L384.1 129.5 L382.4 130.5 L380.3 136.2 L369.9 139.9 L361.7 140.3 L359.8 142.3 L361.2 149.5 L360.1 154.0 L365.3 157.8 L365.2 159.6 L364.2 160.6 L356.4 162.0 L348.0 168.0 L332.1 174.5 L326.8 182.9 L320.2 188.8 L306.5 192.3 L294.7 192.6 L293.7 197.1 L290.9 199.7 L277.9 198.5 L269.8 204.6 L264.9 205.8 L240.8 223.5 L240.2 226.2 L240.2 299.7 L157.9 299.8 L157.6 370.5 L149.0 374.7 L142.9 376.0 L132.7 383.6 L129.7 388.6 L129.6 392.3 L131.2 397.7 L133.1 430.2 L35.7 430.4 L33.0 442.4 L33.4 445.0 L32.2 443.6Z"/>
                        <path class="cm-halo" d="M311.5 26.0 C310.1 28.7 307.1 34.1 302.9 42.3 C298.6 50.4 291.7 67.5 285.8 75.0 C279.9 82.6 274.1 84.0 267.3 87.6 C260.4 91.3 253.7 87.5 244.8 97.2 C235.8 106.8 217.9 132.3 213.4 145.3 C208.8 158.4 223.0 161.2 217.6 175.6 C212.1 189.9 195.3 216.0 180.5 231.3 C165.6 246.6 142.5 256.6 128.6 267.4 C114.6 278.2 108.3 279.8 96.9 296.0 C85.5 312.2 70.9 340.3 60.3 364.6 C49.7 388.8 37.9 428.7 33.4 441.6"/>
                        <path id="cm-route" class="cm-route" d="M311.5 26.0 C310.1 28.7 307.1 34.1 302.9 42.3 C298.6 50.4 291.7 67.5 285.8 75.0 C279.9 82.6 274.1 84.0 267.3 87.6 C260.4 91.3 253.7 87.5 244.8 97.2 C235.8 106.8 217.9 132.3 213.4 145.3 C208.8 158.4 223.0 161.2 217.6 175.6 C212.1 189.9 195.3 216.0 180.5 231.3 C165.6 246.6 142.5 256.6 128.6 267.4 C114.6 278.2 108.3 279.8 96.9 296.0 C85.5 312.2 70.9 340.3 60.3 364.6 C49.7 388.8 37.9 428.7 33.4 441.6"/>
                        <circle class="cm-runner" r="5">
                            <animateMotion dur="9s" repeatCount="indefinite" rotate="auto" calcMode="spline" keyTimes="0;1" keySplines=".45 0 .55 1"><mpath href="#cm-route"/></animateMotion>
                        </circle>
                        @foreach ($mapMarks as $name => $m)
                            <g class="cm-mark" transform="translate({{ $m[0] }} {{ $m[1] }})">
                                <circle r="4"/>
                                <text {!! $labelAttrs($m[2]) !!}>{{ __($name) }}</text>
                            </g>
                        @endforeach
                        @foreach ($cityCards as $city)
                            @continue (! isset($mapPins[$city['name']]))
                            @php $pin = $mapPins[$city['name']]; @endphp
                            <a class="cm-pin" data-city="{{ $city['name'] }}" href="{{ route('properties.index', ['city' => $city['name']]) }}" aria-label="{{ __($city['name']) }}" transform="translate({{ $pin[0] }} {{ $pin[1] }})">
                                <circle class="cm-ring" r="5" style="animation-delay: {{ $loop->index * 300 }}ms"/>
                                <circle class="cm-dot" r="5"/>
                                <text {!! $labelAttrs($pin[2]) !!}>{{ __($city['name']) }}</text>
                            </a>
                        @endforeach
                    </svg>
                </div>
                <div class="cm-legend" aria-hidden="true">
                    <span><i class="cm-key-pin"></i>{{ __('Cities with verified pros') }}</span>
                    <span><i class="cm-key-mark"></i>{{ __('Landmark') }}</span>
                    <span><i class="cm-key-line"></i>{{ __('From Tangier to Lagouira') }}</span>
                </div>
            </div>
            <div data-reveal style="--rd: 120ms">
                <div class="cm-list">
                    @foreach ($cityCards as $city)
                        <article class="cm-item" data-city="{{ $city['name'] }}">
                            <div class="cm-item-top">
                                <span class="cm-item-pin">@include('public.partials.icon', ['icon' => 'map-pin', 'iconSize' => 'h-5 w-5'])</span>
                                <div>
                                    <span class="cm-item-name">{{ __($city['name']) }}</span>
                                    <span class="cm-item-region">{{ __($city['region']) }}</span>
                                </div>
                            </div>
                            <div class="cm-links">
                                <a class="cm-link" href="{{ route('services.index') }}">{{ __('Services') }}</a>
                                <a class="cm-link" href="{{ route('properties.index', ['city' => $city['name']]) }}">
                                    {{ __('Real estate') }}@if ($city['properties'] > 0)&nbsp;<span dir="ltr">({{ $city['properties'] }})</span>@endif
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
<script>
(function () {
    var root = document.querySelector('.cm-band');
    if (!root) return;
    function toggle(city, on) {
        root.querySelectorAll('[data-city="' + city + '"]').forEach(function (el) { el.classList.toggle('is-on', on); });
    }
    root.querySelectorAll('[data-city]').forEach(function (el) {
        var c = el.getAttribute('data-city');
        el.addEventListener('mouseenter', function () { toggle(c, true); });
        el.addEventListener('mouseleave', function () { toggle(c, false); });
        el.addEventListener('focusin', function () { toggle(c, true); });
        el.addEventListener('focusout', function () { toggle(c, false); });
    });
})();
</script>
