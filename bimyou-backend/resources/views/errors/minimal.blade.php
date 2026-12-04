{{--
    Standalone error layout for 500, 503 and the framework's other error pages
    (it replaces the framework's errors::minimal, same sections: code, title, message).
    It must not touch the database, the session, auth() or any other view: those
    may be exactly what failed. The only external things are the Vite stylesheet
    (guarded, optional) and the web fonts (optional).
--}}
@php
    $errorLocale = \App\Support\ErrorPageLocale::apply();
    $errorDir = $errorLocale === 'ar' ? 'rtl' : 'ltr';
    $errorHome = url('/');

    $errorVite = '';
    if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'))) {
        try {
            $errorVite = app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css']);
        } catch (\Throwable) {
            $errorVite = '';
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $errorLocale }}" dir="{{ $errorDir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#021F94">
    <title>@yield('code') — @yield('title') | BIMYON</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,700|tajawal:400,500,700&display=swap" rel="stylesheet">
    {!! $errorVite !!}
    <style>
        :root { --e-blue: #021F94; --e-gold: #C5A059; --e-gold-dark: #B08B43; --e-ink: #0B1F3A; --e-muted: #6B7280; --e-soft: #F2F5FC; --e-line: #E3E8F4; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: linear-gradient(to bottom, var(--e-soft), #fff); color: var(--e-ink); font-family: 'Figtree', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; line-height: 1.5; -webkit-text-size-adjust: 100%; }
        [dir="rtl"] body { font-family: 'Tajawal', 'Figtree', ui-sans-serif, system-ui, sans-serif; }
        .e-card { width: 100%; max-width: 32rem; padding: 40px 28px; text-align: center; background: #fff; border: 1px solid var(--e-line); border-radius: 20px; box-shadow: 0 8px 24px rgba(2, 31, 148, 0.08); }
        .e-logo { display: inline-flex; align-items: center; gap: 8px; color: var(--e-blue); font-size: 20px; font-weight: 700; text-decoration: none; }
        .e-logo img { display: block; width: auto; height: 40px; }
        .e-code { margin: 28px 0 0; color: var(--e-gold); font-size: 72px; font-weight: 700; line-height: 1; direction: ltr; unicode-bidi: isolate; }
        .e-title { margin: 20px 0 0; font-size: 26px; font-weight: 700; line-height: 1.35; }
        .e-bar { display: block; width: 56px; height: 4px; margin: 12px auto 0; background: var(--e-gold); border-radius: 999px; }
        .e-message { margin: 16px 0 0; color: var(--e-muted); }
        .e-button { display: inline-block; margin-top: 28px; padding: 14px 28px; background: var(--e-gold); color: var(--e-ink); font-size: 16px; font-weight: 700; text-decoration: none; border-radius: 14px; }
        .e-button:hover { background: var(--e-gold-dark); }
        .e-button:focus-visible, .e-logo:focus-visible { outline: 2px solid var(--e-gold); outline-offset: 3px; }
    </style>
</head>
<body>
    <main class="e-card">
        <a href="{{ $errorHome }}" class="e-logo" aria-label="BIMYON">
            <img src="{{ asset('images/logo_mark.png') }}" alt="" width="44" height="40">
            <span dir="ltr">BIMYON</span>
        </a>
        <p class="e-code" aria-hidden="true">@yield('code')</p>
        <h1 class="e-title">@yield('title')</h1>
        <span class="e-bar" aria-hidden="true"></span>
        <p class="e-message">@yield('message')</p>
        <a href="{{ $errorHome }}" class="e-button">{{ __('Back to home') }}</a>
    </main>
</body>
</html>
