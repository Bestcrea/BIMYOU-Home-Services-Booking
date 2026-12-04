@php
    $star = function (float $cx, float $cy, float $r): string {
        $points = [];
        for ($k = 0; $k < 10; $k++) {
            $radius = $k % 2 === 0 ? $r : $r * 0.45;
            $angle = -M_PI / 2 + $k * M_PI / 5;
            $points[] = round($cx + $radius * cos($angle), 1).','.round($cy + $radius * sin($angle), 1);
        }

        return implode(' ', $points);
    };
@endphp
<svg viewBox="0 0 640 394" xmlns="http://www.w3.org/2000/svg" class="hiw-svg" @if (($label ?? '') !== '') role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif preserveAspectRatio="xMidYMid meet">
    <g fill="none" stroke="#C2A15E" stroke-width="3" stroke-linecap="round">
        <path d="M40 330v16M32 338h16"/><path d="M590 52v16M582 60h16"/><path d="M600 200v10M595 205h10"/>
    </g>
    <circle cx="48" cy="60" r="5" fill="#8FA6E8"/><circle cx="596" cy="330" r="6" fill="#C2A15E" fill-opacity=".6"/><circle cx="30" cy="190" r="4" fill="#C2A15E" fill-opacity=".6"/>

@if ($n === 1)
    <rect x="60" y="56" width="320" height="236" rx="18" fill="#fff" stroke="#E3E8F3" stroke-width="2"/>
    <path d="M60 74a18 18 0 0 1 18-18h284a18 18 0 0 1 18 18v14H60z" fill="#E8EEFB"/>
    <circle cx="84" cy="72" r="5" fill="#C7D4F4"/><circle cx="102" cy="72" r="5" fill="#C7D4F4"/><circle cx="120" cy="72" r="5" fill="#C7D4F4"/>
    <rect x="84" y="108" width="272" height="96" rx="12" fill="#F4F6FC"/>
    <circle cx="134" cy="156" r="34" fill="#DCE5FA"/>
    <circle cx="134" cy="153" r="12" fill="#E8B58A"/>
    <path d="M112 184c4-16 12-22 22-22s18 6 22 22a34 34 0 0 1-44 0z" fill="#021F94"/>
    <path d="M120 150a14 14 0 0 1 28 0z" fill="#F2C230"/><rect x="117" y="148" width="34" height="5" rx="2.5" fill="#E0A800"/>
    <rect x="184" y="128" width="130" height="12" rx="6" fill="#0E1B3D"/>
    <rect x="184" y="150" width="90" height="9" rx="4.5" fill="#C9D1E3"/>
    @foreach ([0, 1, 2, 3, 4] as $k)
        <polygon points="{{ $star(194 + $k * 22, 182, 9) }}" fill="#C2A15E"/>
    @endforeach
    <circle cx="352" cy="108" r="20" fill="#1E8E4E"/>
    <path d="m342 108 7 7 13-14" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    <rect x="84" y="228" width="136" height="38" rx="19" fill="#C2A15E"/>
    <rect x="232" y="228" width="124" height="38" rx="19" fill="#E8EEFB"/>
    <circle cx="470" cy="236" r="62" fill="#fff" fill-opacity=".75" stroke="#021F94" stroke-width="14"/>
    <path d="M514 280 572 338" stroke="#021F94" stroke-width="22" stroke-linecap="round"/>
    <circle cx="470" cy="234" r="16" fill="#E8B58A"/>
    <path d="M450 228a20 20 0 0 1 40 0z" fill="#F2C230"/><rect x="446" y="226" width="48" height="6" rx="3" fill="#E0A800"/>
    <path d="M440 280c4-22 16-30 30-30s26 8 30 30z" fill="#021F94"/>
@elseif ($n === 2)
    <rect x="215" y="26" width="210" height="342" rx="32" fill="#0E1B3D"/>
    <rect x="227" y="44" width="186" height="306" rx="22" fill="#fff"/>
    <path d="M227 66a22 22 0 0 1 22-22h142a22 22 0 0 1 22 22v40H227z" fill="#021F94"/>
    <rect x="252" y="62" width="70" height="10" rx="5" fill="#fff" fill-opacity=".85"/>
    <rect x="252" y="80" width="46" height="8" rx="4" fill="#fff" fill-opacity=".5"/>
    @foreach ([0, 1, 2, 3] as $k)
        <rect x="{{ 248 + $k * 40 }}" y="122" width="32" height="30" rx="8" fill="{{ $k === 2 ? '#C2A15E' : '#E8EEFB' }}"/>
    @endforeach
    <rect x="244" y="172" width="124" height="32" rx="16" fill="#E8EEFB"/>
    <rect x="290" y="214" width="112" height="32" rx="16" fill="#021F94"/>
    <rect x="244" y="256" width="86" height="32" rx="16" fill="#E8EEFB"/>
    <rect x="290" y="298" width="112" height="32" rx="16" fill="#C2A15E"/>
    <rect x="122" y="84" width="104" height="58" rx="22" fill="#C2A15E"/>
    <circle cx="150" cy="113" r="5" fill="#fff"/><circle cx="174" cy="113" r="5" fill="#fff"/><circle cx="198" cy="113" r="5" fill="#fff"/>
    <rect x="410" y="214" width="112" height="56" rx="22" fill="#021F94"/>
    <circle cx="438" cy="242" r="5" fill="#fff"/><circle cx="462" cy="242" r="5" fill="#fff"/><circle cx="486" cy="242" r="5" fill="#fff"/>
    <circle cx="486" cy="108" r="38" fill="#fff" stroke="#E3E8F3" stroke-width="2"/>
    <rect x="466" y="90" width="40" height="36" rx="8" fill="none" stroke="#021F94" stroke-width="4"/>
    <path d="M466 102h40M478 86v8M494 86v8" stroke="#021F94" stroke-width="4" stroke-linecap="round"/>
    <path d="m478 114 6 6 11-12" fill="none" stroke="#1E8E4E" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    <circle cx="140" cy="290" r="26" fill="#fff" stroke="#E3E8F3" stroke-width="2"/>
    <path d="M128 290h24M140 278v24" stroke="#C2A15E" stroke-width="5" stroke-linecap="round"/>
@elseif ($n === 3)
    <g transform="rotate(-7 300 200)">
        <rect x="140" y="104" width="330" height="198" rx="24" fill="#021F94"/>
        <rect x="140" y="140" width="330" height="40" fill="#0E1B3D"/>
        <rect x="170" y="208" width="58" height="42" rx="10" fill="#C2A15E"/>
        <path d="M170 229h58M199 208v42" stroke="#9C7F3C" stroke-width="2"/>
        <rect x="170" y="268" width="120" height="10" rx="5" fill="#fff" fill-opacity=".55"/>
        <circle cx="408" cy="262" r="20" fill="#C2A15E"/><circle cx="430" cy="262" r="20" fill="#fff" fill-opacity=".85"/>
    </g>
    <circle cx="452" cy="286" r="62" fill="#fff" stroke="#C2A15E" stroke-width="6"/>
    <path d="M430 280v-14a22 22 0 0 1 44 0v14" fill="none" stroke="#021F94" stroke-width="9" stroke-linecap="round"/>
    <rect x="418" y="278" width="68" height="50" rx="12" fill="#021F94"/>
    <circle cx="452" cy="298" r="7" fill="#C2A15E"/><rect x="449" y="302" width="6" height="14" rx="3" fill="#C2A15E"/>
    <ellipse cx="116" cy="316" rx="46" ry="14" fill="#C2A15E"/>
    <path d="M70 316v-16c0 8 20 14 46 14s46-6 46-14v16c0 8-20 14-46 14s-46-6-46-14z" fill="#9C7F3C"/>
    <ellipse cx="116" cy="298" rx="46" ry="14" fill="#E2C57F"/>
    <ellipse cx="116" cy="282" rx="46" ry="14" fill="#C2A15E"/>
    <circle cx="526" cy="104" r="34" fill="#1E8E4E"/>
    <path d="m509 104 12 12 22-24" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
@else
    <rect x="110" y="64" width="420" height="262" rx="26" fill="#fff" stroke="#E3E8F3" stroke-width="2"/>
    <circle cx="170" cy="122" r="28" fill="#DCE5FA"/>
    <circle cx="170" cy="118" r="10" fill="#E8B58A"/>
    <path d="M150 140c4-14 11-19 20-19s16 5 20 19a28 28 0 0 1-40 0z" fill="#021F94"/>
    <path d="M158 114a12 12 0 0 1 24 0z" fill="#F2C230"/>
    <rect x="216" y="104" width="150" height="12" rx="6" fill="#0E1B3D"/>
    <rect x="216" y="126" width="100" height="9" rx="4.5" fill="#C9D1E3"/>
    @foreach ([0, 1, 2, 3, 4] as $k)
        <polygon points="{{ $star(176 + $k * 58, 200, 24) }}" fill="#C2A15E"/>
    @endforeach
    <rect x="140" y="248" width="360" height="12" rx="6" fill="#E8EEFB"/>
    <rect x="140" y="272" width="270" height="12" rx="6" fill="#E8EEFB"/>
    <circle cx="520" cy="84" r="36" fill="#021F94"/>
    <path d="M520 104c-18-12-22-22-22-30a11 11 0 0 1 22-3 11 11 0 0 1 22 3c0 8-4 18-22 30z" fill="#C2A15E"/>
    <rect x="70" y="262" width="110" height="56" rx="22" fill="#C2A15E"/>
    <path d="M70 296l-10 20 30-12z" fill="#C2A15E"/>
    <polygon points="{{ $star(125, 290, 16) }}" fill="#fff"/>
@endif
</svg>
