{{--
    Animated illustration of one trade (inline SVG + CSS, no image files).
    Usage: @include('public.partials.trade-art', ['kind' => 'plumbing', 'artPx' => 64])
    Kinds: painting, carpentry, ironwork, aluminium, plumbing, electricity,
    cleaning, plastering, construction, realestate, generic.
--}}
@once
@push('head')
<style>
    .ta { display: block; border-radius: 26%; overflow: hidden; }
    :where(.ta) [class*="ta-"] { transform-box: fill-box; }
    @keyframes ta-fill { 0% { transform: scaleX(0); opacity: 1; } 70% { transform: scaleX(1); opacity: 1; } 90% { transform: scaleX(1); opacity: 1; } 100% { transform: scaleX(1); opacity: 0; } }
    @keyframes ta-roll { 0% { transform: translateX(0); opacity: 1; } 70% { transform: translateX(72px); opacity: 1; } 71%, 100% { transform: translateX(72px); opacity: 0; } }
    @keyframes ta-saw { 0%, 100% { transform: translateX(-9px); } 50% { transform: translateX(9px); } }
    @keyframes ta-dust { 0% { transform: translateY(0); opacity: 1; } 100% { transform: translateY(26px); opacity: 0; } }
    @keyframes ta-spark { 0% { transform: translate(0, 0); opacity: 1; } 100% { transform: translate(var(--sx), var(--sy)); opacity: 0; } }
    @keyframes ta-pulse { 0%, 100% { transform: scale(.85); opacity: .55; } 50% { transform: scale(1.15); opacity: 1; } }
    @keyframes ta-slide { 0%, 100% { transform: translateX(0); } 50% { transform: translateX(-22px); } }
    @keyframes ta-glint { 0% { transform: translateX(-30px); } 100% { transform: translateX(80px); } }
    @keyframes ta-flow { 0% { transform: translateX(0); } 100% { transform: translateX(54px); } }
    @keyframes ta-drop { 0% { transform: translateY(0); opacity: 1; } 100% { transform: translateY(20px); opacity: 0; } }
    @keyframes ta-flash { 0%, 55%, 100% { opacity: 0; } 62%, 90% { opacity: 1; } }
    @keyframes ta-orbit { to { transform: rotate(360deg); } }
    @keyframes ta-swipe { 0% { transform: translateX(0); } 60%, 100% { transform: translateX(70px); } }
    @keyframes ta-clean { 0% { transform: scaleX(1); } 60%, 100% { transform: scaleX(0); } }
    @keyframes ta-twinkle { 0%, 100% { transform: scale(.4); opacity: .3; } 50% { transform: scale(1); opacity: 1; } }
    @keyframes ta-trowel { 0%, 100% { transform: translate(0, -10px) rotate(-14deg); } 50% { transform: translate(0, 10px) rotate(-14deg); } }
    @keyframes ta-hook { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(24px); } }
    @keyframes ta-brick { 0%, 15% { opacity: 0; transform: translateY(-8px); } 30%, 100% { opacity: 1; transform: translateY(0); } }
    @keyframes ta-swing { 0%, 100% { transform: rotate(-9deg); } 50% { transform: rotate(9deg); } }
    @keyframes ta-bob { 0%, 100% { transform: translateY(-2px); } 50% { transform: translateY(3px); } }
    @keyframes ta-spin { to { transform: rotate(360deg); } }
    .ta-fill { transform-origin: left center; animation: ta-fill 3.6s ease-in-out infinite; }
    .ta-roll { animation: ta-roll 3.6s ease-in-out infinite; }
    .ta-saw { animation: ta-saw 1.8s ease-in-out infinite; }
    .ta-dust { animation: ta-dust 1.2s ease-in infinite; }
    .ta-spark { animation: ta-spark 1.1s ease-out infinite; }
    .ta-pulse { transform-origin: center; animation: ta-pulse 1.6s ease-in-out infinite; }
    .ta-slide { animation: ta-slide 3.6s ease-in-out infinite; }
    .ta-glint { animation: ta-glint 3.6s linear infinite; }
    .ta-flow { animation: ta-flow 1.6s linear infinite; }
    .ta-drop { animation: ta-drop 1.3s ease-in infinite; }
    .ta-flash { animation: ta-flash 1.8s steps(1, end) infinite; }
    .ta-orbit { transform-origin: center; animation: ta-orbit 3.6s linear infinite; }
    .ta-swipe { animation: ta-swipe 3.6s ease-in-out infinite; }
    .ta-clean { transform-origin: right center; animation: ta-clean 3.6s ease-in-out infinite; }
    .ta-twinkle { transform-origin: center; animation: ta-twinkle 1.8s ease-in-out infinite; }
    .ta-trowel { animation: ta-trowel 1.8s ease-in-out infinite; }
    .ta-hook { animation: ta-hook 2.4s ease-in-out infinite; }
    .ta-brick { animation: ta-brick 3.6s ease-out infinite; }
    .ta-swing { transform-origin: top left; animation: ta-swing 2.4s ease-in-out infinite; }
    .ta-bob { animation: ta-bob 2.4s ease-in-out infinite; }
    .ta-spin { transform-origin: center; animation: ta-spin 14s linear infinite; }
    .ta-spin-r { transform-origin: center; animation: ta-spin 9.5s linear infinite reverse; }
    @media (prefers-reduced-motion: reduce) { .ta [class*="ta-"] { animation: none !important; } }
</style>
@endpush
@endonce
@php
    $artKind = $kind ?? 'generic';
    $artClass = $artSize ?? '';
    $artPx = isset($artPx) ? (int) $artPx : null;
    $artGrad = [
        'painting' => ['#FFE6D5', '#FFC9A3'],
        'carpentry' => ['#F6E7CF', '#E4C092'],
        'ironwork' => ['#2B3445', '#475066'],
        'aluminium' => ['#DCEBFA', '#B4D2F0'],
        'plumbing' => ['#D9F0FF', '#9FD3F5'],
        'electricity' => ['#1B2B6B', '#2B44A8'],
        'cleaning' => ['#D7F7EE', '#A6E8D5'],
        'plastering' => ['#EDEAF5', '#D2CBE8'],
        'construction' => ['#FFF0D2', '#FFD58A'],
        'realestate' => ['#E9EEFF', '#C3D2FF'],
        'generic' => ['#EAF0FF', '#D3DEF7'],
    ][$artKind] ?? ['#EAF0FF', '#D3DEF7'];
    $clip = [
        'painting' => [12, 20, 76, 62, 6],
        'plastering' => [10, 20, 80, 62, 5],
        'cleaning' => [12, 16, 76, 66, 6],
        'aluminium' => [22, 18, 56, 64, 2],
    ][$artKind] ?? [0, 0, 100, 100, 0];
    $gid = 'ta-g-'.$artKind.'-'.substr(md5((string) microtime(true).random_int(0, 99999)), 0, 6);
@endphp
<svg class="ta {{ $artClass }}"@if ($artPx) width="{{ $artPx }}" height="{{ $artPx }}" style="width: {{ $artPx }}px; height: {{ $artPx }}px; flex: none"@endif viewBox="0 0 100 100" role="img" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $artGrad[0] }}"/>
            <stop offset="1" stop-color="{{ $artGrad[1] }}"/>
        </linearGradient>
        <clipPath id="{{ $gid }}-c"><rect x="{{ $clip[0] }}" y="{{ $clip[1] }}" width="{{ $clip[2] }}" height="{{ $clip[3] }}" rx="{{ $clip[4] }}"/></clipPath>
    </defs>
    <rect width="100" height="100" fill="url(#{{ $gid }})"/>
    @switch($artKind)
        @case('painting')
            <rect x="12" y="20" width="76" height="62" rx="6" fill="#fff" fill-opacity=".9"/>
            <g clip-path="url(#{{ $gid }}-c)"><rect class="ta-fill" x="12" y="20" width="76" height="62" fill="#E4572E"/></g>
            <g class="ta-roll">
                <rect x="9" y="24" width="22" height="13" rx="4" fill="#8A2D14"/>
                <rect x="9" y="24" width="22" height="4" rx="2" fill="#fff" fill-opacity=".3"/>
                <path d="M20 37 L25 45 L25 64" fill="none" stroke="#3A3A3A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="22.5" y="62" width="5" height="14" rx="2.5" fill="#3A3A3A"/>
            </g>
            @break
        @case('carpentry')
            <rect x="12" y="54" width="76" height="20" rx="4" fill="#B07A3F"/>
            <path d="M16 59H84M16 64H84M16 69H84" stroke="#8C5A26" stroke-width="1.1" stroke-linecap="round"/>
            <circle cx="66" cy="64" r="3" fill="none" stroke="#8C5A26"/>
            <g class="ta-saw">
                <path d="M34 32H68V46L66 50L64 46L62 50L60 46L58 50L56 46L54 50L52 46L50 50L48 46L46 50L44 46L42 50L40 46L38 50L36 46H34Z" fill="#D7DCE4" stroke="#8A93A3" stroke-width="1"/>
                <rect x="22" y="28" width="16" height="22" rx="6" fill="#7A4A1E"/>
                <rect x="26" y="33" width="8" height="12" rx="4" fill="#E8D2B0"/>
            </g>
            <circle class="ta-dust" cx="40" cy="52" r="1.6" fill="#F3D9A4"/>
            <circle class="ta-dust" style="animation-delay:-.4s" cx="52" cy="52" r="1.6" fill="#F3D9A4"/>
            <circle class="ta-dust" style="animation-delay:-.8s" cx="64" cy="52" r="1.6" fill="#F3D9A4"/>
            @break
        @case('ironwork')
            <rect x="8" y="58" width="84" height="14" rx="3" fill="#8B94A5"/>
            <rect x="8" y="58" width="84" height="4" rx="2" fill="#fff" fill-opacity=".35"/>
            <rect x="30" y="72" width="40" height="10" rx="2" fill="#1E2430"/>
            <circle class="ta-pulse" cx="50" cy="58" r="13" fill="#FFA630" fill-opacity=".3"/>
            <circle cx="50" cy="58" r="4.5" fill="#FFE08A"/>
            <path d="M78 14L55 49" stroke="#11151D" stroke-width="6" stroke-linecap="round"/>
            <path d="M55 49L51 55" stroke="#FF8A1F" stroke-width="3" stroke-linecap="round"/>
            @foreach ([[-22, -24, 0], [-12, -30, .2], [0, -34, .4], [12, -30, .6], [22, -24, .8], [-30, -10, .3], [30, -10, .7]] as $sp)
                <line class="ta-spark" style="--sx: {{ $sp[0] }}px; --sy: {{ $sp[1] }}px; animation-delay: -{{ $sp[2] }}s" x1="50" y1="56" x2="50" y2="52" stroke="#FFC857" stroke-width="1.8" stroke-linecap="round"/>
            @endforeach
            @break
        @case('aluminium')
            <rect x="18" y="14" width="64" height="72" rx="5" fill="#F3F8FF"/>
            <rect x="22" y="18" width="27" height="64" rx="2" fill="#7FB5EA" fill-opacity=".55" stroke="#B7C2D0" stroke-width="2.2"/>
            <g class="ta-slide">
                <rect x="51" y="18" width="27" height="64" rx="2" fill="#7FB5EA" fill-opacity=".55" stroke="#B7C2D0" stroke-width="2.2"/>
                <rect x="53" y="46" width="3" height="12" rx="1.5" fill="#5C6B7F"/>
            </g>
            <g clip-path="url(#{{ $gid }}-c)"><path class="ta-glint" d="M0 18H10L-14 82H-24Z" fill="#fff" fill-opacity=".5"/></g>
            <rect x="18" y="14" width="64" height="72" rx="5" fill="none" stroke="#9AA8BA" stroke-width="4"/>
            @break
        @case('plumbing')
            <path d="M8 28H62V58" fill="none" stroke="#5E7A94" stroke-width="11" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M8 28H62V58" fill="none" stroke="#9DB6CC" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="54" y="56" width="16" height="7" rx="2" fill="#3F566B"/>
            @foreach ([0, 11, 22, 33, 44] as $x)
                <circle class="ta-flow" style="animation-delay: -{{ $x / 30 }}s" cx="{{ 8 + $x }}" cy="28" r="2.2" fill="#3FA7F0"/>
            @endforeach
            @foreach ([0, .43, .86] as $d)
                <path class="ta-drop" style="animation-delay: -{{ $d }}s" d="M62 61Q66 67 62 69Q58 67 62 61Z" fill="#2E93E6"/>
            @endforeach
            @break
        @case('electricity')
            <circle class="ta-pulse" cx="52" cy="44" r="28" fill="#FFE066" fill-opacity=".25"/>
            <circle cx="52" cy="44" r="18" fill="#FFE680"/>
            <circle cx="46" cy="38" r="5" fill="#fff" fill-opacity=".6"/>
            <path d="M46 58V50L49 46L52 50L55 46L58 50V58" fill="none" stroke="#E07B00" stroke-width="1.8"/>
            <rect x="44" y="62" width="16" height="11" rx="3" fill="#9AA3B5"/>
            <path d="M44 65H60M44 68.5H60" stroke="#6C7587"/>
            <rect x="47" y="73" width="10" height="4" rx="2" fill="#6C7587"/>
            <path class="ta-flash" d="M24 14L14 36H22L16 58L32 30H24L30 14Z" fill="#FFD84A"/>
            <g class="ta-orbit"><circle cx="83" cy="44" r="1.8" fill="#8FD3FF"/><circle cx="21" cy="44" r="1.8" fill="#8FD3FF"/><circle cx="52" cy="13" r="1.8" fill="#8FD3FF"/><circle cx="52" cy="75" r="1.8" fill="#8FD3FF"/></g>
            @break
        @case('cleaning')
            <rect x="12" y="16" width="76" height="66" rx="6" fill="#fff" fill-opacity=".9"/>
            <g clip-path="url(#{{ $gid }}-c)"><rect class="ta-clean" x="12" y="16" width="76" height="66" fill="#9C8A6A" fill-opacity=".4"/></g>
            <g class="ta-swipe"><rect x="9" y="8" width="6" height="74" rx="3" fill="#16A085"/><rect x="7" y="4" width="10" height="8" rx="3" fill="#0B6E5C"/></g>
            <path class="ta-twinkle" d="M26 26L28 31L33 32L28 33L26 38L24 33L19 32L24 31Z" fill="#29C7A5"/>
            <path class="ta-twinkle" style="animation-delay:-.6s" d="M48 52L50 57L55 58L50 59L48 64L46 59L41 58L46 57Z" fill="#29C7A5"/>
            <path class="ta-twinkle" style="animation-delay:-1.2s" d="M70 24L72 29L77 30L72 31L70 36L68 31L63 30L68 29Z" fill="#29C7A5"/>
            @break
        @case('plastering')
            <rect x="10" y="20" width="80" height="62" rx="5" fill="#B9AFA0"/>
            <g fill="#8E8374" fill-opacity=".7"><circle cx="20" cy="30" r="1.3"/><circle cx="38" cy="44" r="1.3"/><circle cx="56" cy="30" r="1.3"/><circle cx="74" cy="58" r="1.3"/><circle cx="26" cy="64" r="1.3"/><circle cx="62" cy="70" r="1.3"/></g>
            <g clip-path="url(#{{ $gid }}-c)"><rect class="ta-fill" x="10" y="20" width="80" height="62" fill="#F6F3EE"/></g>
            <g class="ta-roll"><g class="ta-trowel"><rect x="6" y="38" width="8" height="24" rx="2" fill="#C9CED8" stroke="#8C93A3"/><rect x="12" y="46" width="14" height="6" rx="3" fill="#5B3A1E"/></g></g>
            @break
        @case('construction')
            <rect x="0" y="84" width="100" height="16" fill="#C79A4E"/>
            @foreach ([[10, 76, 0], [24, 76, .1], [38, 76, .2], [52, 76, .3], [17, 67, .5], [31, 67, .6], [45, 67, .7], [24, 58, .9], [38, 58, 1]] as $b)
                <rect class="ta-brick" style="animation-delay: {{ $b[2] }}s" x="{{ $b[0] }}" y="{{ $b[1] }}" width="13" height="8" rx="1.5" fill="#C4572E"/>
            @endforeach
            <path d="M80 84V12M36 14H94" stroke="#3A3F4B" stroke-width="4" stroke-linecap="round"/>
            <rect x="84" y="10" width="10" height="8" rx="1" fill="#6A7283"/>
            <path d="M80 12L60 14M80 12L94 14" stroke="#3A3F4B" stroke-width="1.2"/>
            <g class="ta-hook"><path d="M48 15V32" stroke="#3A3F4B" stroke-width="1.4"/><rect x="41" y="32" width="14" height="8" rx="1.5" fill="#D9663A"/></g>
            @break
        @case('realestate')
            <g class="ta-spin"><g stroke="#E6B340" stroke-width="2" stroke-linecap="round"><path d="M80 6V11M80 33V38M64 22H69M91 22H96M69 11L73 15M87 29L91 33M69 33L73 29M87 15L91 11"/></g></g>
            <circle cx="80" cy="22" r="7" fill="#F2C14E"/>
            <rect x="0" y="82" width="100" height="18" fill="#B7E4C7"/>
            <rect x="26" y="48" width="48" height="34" rx="2" fill="#fff"/>
            <path d="M19 50L50 24L81 50Z" fill="#021F94"/>
            <rect x="45" y="62" width="11" height="20" rx="2" fill="#C5A059"/>
            <rect x="31" y="55" width="9" height="9" rx="1.5" fill="#9CC4F2"/>
            <rect x="60" y="55" width="9" height="9" rx="1.5" fill="#9CC4F2"/>
            <path d="M12 58V84" stroke="#6B4A2B" stroke-width="2.4" stroke-linecap="round"/>
            <g class="ta-swing"><rect x="10" y="59" width="20" height="11" rx="2" fill="#D64545"/><path d="M14 63H26M14 66.5H23" stroke="#fff" stroke-width="1.4" stroke-linecap="round"/></g>
            <g class="ta-bob"><circle cx="88" cy="62" r="3.4" fill="none" stroke="#C5A059" stroke-width="1.8"/><path d="M88 65.4V75M88 72H91" stroke="#C5A059" stroke-width="1.8" stroke-linecap="round"/></g>
            @break
        @default
            <g class="ta-spin"><circle cx="40" cy="52" r="20" fill="#021F94" fill-opacity=".9"/><circle cx="40" cy="52" r="7" fill="#fff" fill-opacity=".85"/></g>
            <g class="ta-spin-r"><circle cx="70" cy="36" r="13" fill="#C5A059" fill-opacity=".9"/><circle cx="70" cy="36" r="4.5" fill="#fff" fill-opacity=".85"/></g>
    @endswitch
</svg>
