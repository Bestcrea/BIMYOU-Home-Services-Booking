@php
    $currentLocale = app()->getLocale();
    $isRtl = $currentLocale === 'ar';
    $localeNames = ['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'];
    $navLinks = [
        ['href' => route('services.index'), 'label' => __('Services'), 'on' => request()->routeIs('services.*')],
        ['href' => route('properties.index'), 'label' => __('Real estate'), 'on' => request()->routeIs('properties.*')],
        ['href' => route('how-it-works'), 'label' => __('How it works'), 'on' => request()->routeIs('how-it-works')],
        ['href' => route('become-a-pro'), 'label' => __('Become a pro'), 'on' => request()->routeIs('become-a-pro')],
        ['href' => route('pricing'), 'label' => __('Pricing'), 'on' => request()->routeIs('pricing')],
        ['href' => route('faq'), 'label' => __('FAQ'), 'on' => request()->routeIs('faq')],
    ];
    $hasAccountPage = \Illuminate\Support\Facades\Route::has('account');
    $showPrivacy = \App\Support\PublicSite::legalExists('privacy');
    $showTerms = \App\Support\PublicSite::legalExists('terms');

    // Pages fill these optional sections: title, meta_description, canonical, robots, og_image, og_type.
    // Sections set inline with a string value are HTML-escaped when stored, so decode once and escape again on output.
    $decode = static fn (string $html): string => html_entity_decode(trim($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $pageTitle = $__env->hasSection('title') ? $decode($__env->yieldContent('title')) : '';
    $metaDescription = $__env->hasSection('meta_description') ? $decode($__env->yieldContent('meta_description')) : '';
    if ($metaDescription === '') {
        $metaDescription = __('BIMYON connects homeowners with verified tradespeople. Book plumbers, electricians, painters and more.');
    }
    $fullTitle = $pageTitle !== '' ? $pageTitle.' | BIMYON' : 'BIMYON — '.__('Find trusted tradespeople');
    $canonicalUrl = $__env->hasSection('canonical') ? $decode($__env->yieldContent('canonical')) : url()->current();
    $ogImage = $__env->hasSection('og_image') ? $decode($__env->yieldContent('og_image')) : asset('images/og-logo.png');
    $ogType = $__env->hasSection('og_type') ? $decode($__env->yieldContent('og_type')) : 'website';
    $robotsMeta = $__env->hasSection('robots') ? $decode($__env->yieldContent('robots')) : '';
    $ogLocale = ['ar' => 'ar_AR', 'fr' => 'fr_FR', 'en' => 'en_US'][$currentLocale] ?? 'en_US';
    $shareTitle = $pageTitle !== '' ? $pageTitle : $fullTitle;
    $bottomNav = [
        ['href' => route('home'), 'label' => __('Home'), 'icon' => 'home', 'on' => request()->routeIs('home')],
        ['href' => route('services.index'), 'label' => __('Services'), 'icon' => 'grid', 'on' => request()->routeIs('services.*')],
        ['href' => route('become-a-pro'), 'label' => __('Become a pro'), 'icon' => 'briefcase', 'on' => request()->routeIs('become-a-pro', 'register.tradesperson')],
        auth()->check()
            ? ['href' => route('dashboard'), 'label' => __('Dashboard'), 'icon' => 'user', 'on' => request()->routeIs('dashboard')]
            : ['href' => route('login'), 'label' => __('Sign in'), 'icon' => 'user', 'on' => request()->routeIs('login', 'register', 'register.client', 'verify-otp*')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#021F94">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @if ($robotsMeta !== '')
        <meta name="robots" content="{{ $robotsMeta }}">
    @endif
    <meta property="og:site_name" content="BIMYON">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $shareTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="{{ $ogLocale }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="BIMYON">
    <meta name="twitter:card" content="{{ $__env->hasSection('og_image') ? 'summary' : 'summary_large_image' }}">
    <meta name="twitter:title" content="{{ $shareTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|tajawal:400,500,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('public.partials.motion')
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-bimyon-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-[14px] focus:bg-white focus:px-4 focus:py-2 focus:text-imperial-blue">{{ __('Skip to content') }}</a>

    <header class="sticky top-0 z-40 border-b border-bimyon-line bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="BIMYON">
                <img src="{{ asset('images/logo_mark.png') }}" alt="" width="40" height="36" class="h-9 w-auto">
                <span dir="ltr" class="text-lg font-bold text-imperial-blue">BIMYON</span>
            </a>

            <nav class="ms-6 hidden items-center gap-1 xl:flex" aria-label="{{ __('Main navigation') }}">
                @foreach ($navLinks as $item)
                    <a href="{{ $item['href'] }}" @if ($item['on']) aria-current="page" @endif class="rounded-full px-3 py-2 text-sm font-medium transition {{ $item['on'] ? 'bg-bimyon-gold-soft text-imperial-blue' : 'text-bimyon-ink hover:bg-bimyon-soft' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="ms-auto flex items-center gap-2 sm:gap-3">
                <details class="relative" data-lang-menu>
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full border border-bimyon-line bg-white px-4 py-2.5 text-base font-bold text-bimyon-ink transition hover:border-imperial-blue hover:text-imperial-blue [&::-webkit-details-marker]:hidden"
                             aria-label="{{ __('Language') }}: {{ $localeNames[$currentLocale] ?? $currentLocale }}">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="h-7 w-7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.2-2.4 3.3-5.4 3.3-9S14.2 5.4 12 3m0 18c-2.2-2.4-3.3-5.4-3.3-9S9.8 5.4 12 3m-8.6 9h17.2"/></svg>
                        <span dir="ltr">{{ strtoupper($currentLocale) }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-5 w-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </summary>
                    <ul class="absolute end-0 top-full z-50 mt-2 w-52 overflow-hidden rounded-2xl border border-bimyon-line bg-white py-1 shadow-xl">
                        @foreach ($localeNames as $code => $label)
                            <li>
                                <a href="{{ route('locale.switch', $code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
                                   @if ($currentLocale === $code) aria-current="true" @endif
                                   class="flex items-center justify-between gap-3 px-4 py-3 text-base transition hover:bg-bimyon-soft {{ $currentLocale === $code ? 'font-bold text-imperial-blue' : 'text-bimyon-ink' }}">
                                    <span>{{ $label }}</span>
                                    @if ($currentLocale === $code)
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" class="h-5 w-5 text-bimyon-gold" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>

                <div class="hidden items-center gap-2 xl:flex">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline">{{ __('Dashboard') }}</a>
                        @if ($hasAccountPage)
                            <a href="{{ route('account') }}" @if (request()->routeIs('account*')) aria-current="page" @endif class="rounded-full px-3 py-2 text-sm font-medium text-imperial-blue hover:bg-bimyon-soft">{{ __('Account') }}</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm text-bimyon-ink hover:bg-bimyon-soft">{{ __('Sign out') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="rounded-full px-3 py-2 text-sm font-medium text-imperial-blue hover:bg-bimyon-soft">{{ __('Sign in') }}</a>
                        <a href="{{ route('register') }}" class="btn btn-sm btn-gold">{{ __('Register') }}</a>
                    @endauth
                </div>

                <details class="relative xl:hidden">
                    <summary class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full border border-bimyon-line text-imperial-blue" aria-label="{{ __('Menu') }}">
                        @include('public.partials.icon', ['icon' => 'bars', 'iconSize' => 'h-5 w-5'])
                    </summary>
                    <div class="absolute end-0 top-full z-50 mt-2 w-64 rounded-2xl border border-bimyon-line bg-white p-2 shadow-card">
                        @foreach ($navLinks as $item)
                            <a href="{{ $item['href'] }}" @if ($item['on']) aria-current="page" @endif class="block rounded-[14px] px-4 py-3 text-sm font-medium {{ $item['on'] ? 'bg-bimyon-gold-soft text-imperial-blue' : 'text-bimyon-ink hover:bg-bimyon-soft' }}">{{ $item['label'] }}</a>
                        @endforeach
                        <a href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif class="block rounded-[14px] px-4 py-3 text-sm font-medium text-bimyon-ink hover:bg-bimyon-soft">{{ __('About') }}</a>
                        <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif class="block rounded-[14px] px-4 py-3 text-sm font-medium text-bimyon-ink hover:bg-bimyon-soft">{{ __('Contact') }}</a>
                        <div class="mt-2 border-t border-bimyon-line pt-2">
                            @auth
                                <a href="{{ route('dashboard') }}" class="block rounded-[14px] px-4 py-3 text-sm font-medium text-imperial-blue hover:bg-bimyon-soft">{{ __('Dashboard') }}</a>
                                @if ($hasAccountPage)
                                    <a href="{{ route('account') }}" class="block rounded-[14px] px-4 py-3 text-sm font-medium text-imperial-blue hover:bg-bimyon-soft">{{ __('Account') }}</a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="block w-full rounded-[14px] px-4 py-3 text-start text-sm font-medium text-bimyon-ink hover:bg-bimyon-soft">{{ __('Sign out') }}</button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="block rounded-[14px] px-4 py-3 text-sm font-medium text-imperial-blue hover:bg-bimyon-soft">{{ __('Sign in') }}</a>
                                <a href="{{ route('register') }}" class="btn btn-gold mt-1 w-full">{{ __('Register') }}</a>
                            @endauth
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="border-b border-green-200 bg-green-50 px-4 py-3 text-center text-sm text-green-800" role="status">
            {{ __(session('status')) }}
        </div>
    @endif

    <main id="main" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('content')
    </main>

    <footer class="mt-auto bg-bimyon-deep text-sm text-white/80">
        <div class="h-1 bg-gradient-to-r from-bimyon-gold via-bimyon-gold-soft to-bimyon-gold" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 pb-28 pt-12 sm:px-6 md:pb-10 lg:px-8">
            <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 md:grid-cols-4">
                <div>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3" aria-label="BIMYON">
                        <span class="rounded-2xl bg-white p-2 shadow-card"><img src="{{ asset('images/logo_mark.png') }}" alt="" width="44" height="40" class="h-10 w-auto"></span>
                        <span dir="ltr" class="text-xl font-bold text-white">BIMYON</span>
                    </a>
                    <p class="mt-4 max-w-xs text-white/70">{{ __('Trusted tradespeople, booked in minutes.') }}</p>
                </div>
                <div>
                    <p class="mb-3 font-bold text-bimyon-gold">{{ __('Services') }}</p>
                    <ul class="space-y-2">
                        <li><a href="{{ route('services.index') }}" class="hover:text-white">{{ __('All categories') }}</a></li>
                        <li><a href="{{ route('properties.index') }}" class="hover:text-white">{{ __('Real estate') }}</a></li>
                        <li><a href="{{ route('become-a-pro') }}" class="hover:text-white">{{ __('Become a pro') }}</a></li>
                        <li><a href="{{ route('how-it-works') }}" class="hover:text-white">{{ __('How it works') }}</a></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-3 font-bold text-bimyon-gold">{{ __('Company') }}</p>
                    <ul class="space-y-2">
                        <li><a href="{{ route('about') }}" class="hover:text-white">{{ __('About') }}</a></li>
                        <li><a href="{{ route('pricing') }}" class="hover:text-white">{{ __('Pricing') }}</a></li>
                        <li><a href="{{ route('faq') }}" class="hover:text-white">{{ __('FAQ') }}</a></li>
                        <li><a href="{{ route('contact') }}" class="hover:text-white">{{ __('Contact') }}</a></li>
                        @if ($showPrivacy)
                            <li><a href="{{ route('privacy') }}" class="hover:text-white">{{ __('Privacy policy') }}</a></li>
                        @endif
                        @if ($showTerms)
                            <li><a href="{{ route('terms') }}" class="hover:text-white">{{ __('Terms of service') }}</a></li>
                        @endif
                    </ul>
                </div>
                <div>
                    <p class="mb-3 font-bold text-bimyon-gold">{{ __('Account') }}</p>
                    <ul class="space-y-2">
                        <li><a href="{{ route('login') }}" class="hover:text-white">{{ __('Sign in') }}</a></li>
                        <li><a href="{{ route('register.client') }}" class="hover:text-white">{{ __('Register as client') }}</a></li>
                        <li><a href="{{ route('register.tradesperson') }}" class="hover:text-white">{{ __('Register as pro') }}</a></li>
                    </ul>
                </div>
            </div>
            <p class="mt-10 border-t border-white/10 pt-6 text-center text-white/50">&copy; {{ date('Y') }} BIMYON. {{ __('All rights reserved.') }} {{ __('Developed by') }} <a href="https://www.bestcrea.com" target="_blank" rel="noopener" class="font-semibold text-white/80 underline-offset-2 hover:text-white hover:underline">Bestcrea</a></p>
        </div>
    </footer>

    <nav class="fixed inset-x-3 bottom-3 z-40 md:hidden" aria-label="{{ __('Quick navigation') }}">
        <ul class="mx-auto flex max-w-md items-stretch justify-around rounded-[28px] bg-gradient-to-b from-imperial-blue to-bimyon-dark px-2 py-2 shadow-bar">
            @foreach ($bottomNav as $item)
                <li class="min-w-0 flex-1">
                    <a href="{{ $item['href'] }}" @if ($item['on']) aria-current="page" @endif
                       class="flex flex-col items-center gap-1 rounded-2xl px-1 py-1.5 text-[11px] font-medium leading-tight {{ $item['on'] ? 'text-bimyon-gold' : 'text-white/90' }}">
                        @include('public.partials.icon', ['icon' => $item['icon'], 'iconSize' => 'h-5 w-5'])
                        <span class="max-w-full truncate">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
<script>
    document.addEventListener('click', function (e) {
        document.querySelectorAll('[data-lang-menu][open]').forEach(function (d) {
            if (!d.contains(e.target)) { d.removeAttribute('open'); }
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('[data-lang-menu][open]').forEach(function (d) { d.removeAttribute('open'); });
        }
    });
</script>
@include('public.partials.password-toggle', ['enhance' => true])
</body>
</html>
