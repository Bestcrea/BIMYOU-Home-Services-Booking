@php
    $heroVisual = $heroVisual ?? 'none';
    $hasVisual = $heroVisual !== 'none';
@endphp
@push('head')
    <style>
        .pg-hero { position: relative; overflow: hidden; background: linear-gradient(180deg, #F4F7FD 0%, #fff 100%); border-bottom: 1px solid #E3E8F3; }
        .pg-blob { position: absolute; border-radius: 50%; filter: blur(44px); opacity: .6; animation: pg-float 9s ease-in-out infinite; pointer-events: none; }
        .pg-blob--a { width: 22rem; height: 22rem; background: #DCE5FA; top: -9rem; inset-inline-end: -6rem; }
        .pg-blob--b { width: 16rem; height: 16rem; background: #F3E6C4; bottom: -7rem; inset-inline-start: -4rem; animation-delay: -4s; }
        .pg-hero-grid { position: relative; display: grid; gap: 2.5rem; align-items: center; padding: 3rem 0 0; }
        .pg-hero-copy { padding-bottom: 3rem; }
        .pg-hero--center .pg-hero-copy { text-align: center; padding-bottom: 3.5rem; }
        .pg-hero--center .pg-crumbs, .pg-hero--center .pg-actions { justify-content: center; }
        .pg-hero--center .pg-sub { margin-inline: auto; }
        @media (min-width: 900px) {
            .pg-hero-grid.has-visual { grid-template-columns: 1.05fr .95fr; padding-top: 4rem; }
            .pg-hero-grid.has-visual .pg-hero-copy { padding-bottom: 4rem; }
        }
        .pg-crumbs { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; font-size: .875rem; color: #6B7690; }
        .pg-crumbs a { color: #021F94; font-weight: 600; }
        .pg-crumbs a:hover { text-decoration: underline; }
        .pg-hero h1 { margin-top: 1rem; font-size: 2.4rem; line-height: 1.15; font-weight: 800; color: #0E1B3D; }
        @media (min-width: 768px) { .pg-hero h1 { font-size: 3.2rem; } }
        .pg-sub { margin-top: 1.1rem; max-width: 36rem; font-size: 1.15rem; line-height: 1.7; color: #6B7690; }
        .pg-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.9rem; }
        .pg-in { opacity: 0; transform: translateY(18px); animation: pg-in .7s cubic-bezier(.2,.7,.2,1) forwards; animation-delay: var(--d, 0ms); }

        .pg-visual { position: relative; width: 100%; max-width: 36rem; margin-inline: auto; align-self: end; }
        .pg-arch-wrap { position: relative; aspect-ratio: 1389 / 1000; }
        .pg-arch { position: absolute; bottom: 0; inset-inline: 7%; height: 92%; border-radius: 999px 999px 0 0; background: linear-gradient(180deg, #DCE5FA 0%, #C7D4F4 100%); }
        .pg-arch::before { content: ""; position: absolute; inset: 7% 8% 0; border-radius: 999px 999px 0 0; background: linear-gradient(180deg, rgba(255,255,255,.55), rgba(255,255,255,0)); }
        .pg-photo { position: absolute; bottom: 0; inset-inline: 0; width: 100%; height: auto; }
        .pg-cycle { position: relative; aspect-ratio: 640 / 394; border-radius: 2rem; background: #FBF3E3; overflow: hidden; box-shadow: 0 20px 50px rgba(20,40,100,.12); margin-bottom: 3rem; }
        .pg-cycle > * { position: absolute; inset: 1.25rem; opacity: 0; animation: pg-cycle 12s infinite; }
        .pg-cycle > *:nth-child(2) { animation-delay: 3s; }
        .pg-cycle > *:nth-child(3) { animation-delay: 6s; }
        .pg-cycle > *:nth-child(4) { animation-delay: 9s; }
        @keyframes pg-cycle { 0% { opacity: 0; transform: scale(.94); } 5%, 22% { opacity: 1; transform: none; } 27%, 100% { opacity: 0; transform: scale(1.03); } }
        @media (prefers-reduced-motion: reduce) {
            .pg-in { opacity: 1; transform: none; animation: none; }
            .pg-blob { animation: none; }
            .pg-cycle > * { animation: none; }
            .pg-cycle > *:first-child { opacity: 1; }
        }
    </style>
@endpush
<section class="pg-hero {{ $hasVisual ? '' : 'pg-hero--center' }}">
    <span class="pg-blob pg-blob--a" aria-hidden="true"></span>
    <span class="pg-blob pg-blob--b" aria-hidden="true"></span>
    <div class="pg-wrap">
        <div class="pg-hero-grid {{ $hasVisual ? 'has-visual' : '' }}">
            <div class="pg-hero-copy">
                <nav class="pg-crumbs pg-in" style="--d: 0ms" aria-label="{{ __('Breadcrumb') }}">
                    <a href="{{ route('home') }}">{{ __('Home') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ $crumb ?? $pageTitle }}</span>
                </nav>
                @if (! empty($eyebrow))
                    <span class="pg-eyebrow pg-in mt-4" style="--d: 80ms; margin-top: 1.1rem">{{ $eyebrow }}</span>
                @endif
                <h1 class="pg-in" style="--d: 140ms">{{ $pageTitle }}</h1>
                @if (! empty($pageSubtitle))
                    <p class="pg-sub pg-in" style="--d: 240ms">{{ $pageSubtitle }}</p>
                @endif
                @if (! empty($ctaPrimary) || ! empty($ctaSecondary))
                    <div class="pg-actions pg-in" style="--d: 340ms">
                        @if (! empty($ctaPrimary))
                            <a href="{{ $ctaPrimary[1] }}" class="btn btn-lg btn-gold">{{ $ctaPrimary[0] }}</a>
                        @endif
                        @if (! empty($ctaSecondary))
                            <a href="{{ $ctaSecondary[1] }}" class="btn btn-lg btn-outline">{{ $ctaSecondary[0] }}</a>
                        @endif
                    </div>
                @endif
            </div>

            @if ($heroVisual === 'team')
                <div class="pg-visual pg-in" style="--d: 220ms">
                    <div class="pg-arch-wrap">
                        <div class="pg-arch" aria-hidden="true"></div>
                        <picture>
                            <source srcset="{{ asset('images/team-bimyon.webp') }}" type="image/webp">
                            <img src="{{ asset('images/team-bimyon.png') }}" alt="{{ __('BIMYON team of building trades professionals') }}" width="1389" height="796" fetchpriority="high" decoding="async" class="pg-photo">
                        </picture>
                    </div>
                </div>
            @elseif ($heroVisual === 'cycle')
                <div class="pg-visual pg-in" style="--d: 220ms">
                    <div class="pg-cycle">
                        @foreach ([1, 2, 3, 4] as $n)
                            <div>@include('public.partials.how-it-works-art', ['n' => $n, 'label' => ''])</div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
