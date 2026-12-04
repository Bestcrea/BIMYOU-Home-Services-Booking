@php
    $adminLocale = app()->getLocale();
    $adminDir = $adminLocale === 'ar' ? 'rtl' : 'ltr';
    $adminUser = auth()->user();
    $isFullAdmin = $adminUser?->hasRole('admin') ?? false;
    $canPayouts = $adminUser?->hasAnyRole(['admin', 'finance']) ?? false;
    $canSupport = $adminUser?->hasAnyRole(['admin', 'support']) ?? false;
    $pendingProperties = $canSupport ? \App\Models\Property::query()->where('status', \App\Enums\PropertyStatus::Pending->value)->count() : 0;
    $newMessages = $canSupport ? \App\Models\ContactMessage::query()->where('status', \App\Enums\ContactMessageStatus::New->value)->count() : 0;
    $roleLabel = $isFullAdmin ? __('Administrator') : ($adminUser?->hasRole('finance') ? __('Finance') : __('Support'));
    $adminAvatar = \App\Support\Uploads::url($adminUser?->avatar_path);
    $initial = mb_strtoupper(mb_substr((string) ($adminUser?->name ?? 'A'), 0, 1));

    // [route, active pattern, label, icon, badge, visible]
    $nav = [
        ['admin.dashboard', 'admin.dashboard', __('Dashboard'), 'home', 0, true],
        ['admin.verification', 'admin.verification', __('Verification Queue'), 'shield', 0, true],
        ['admin.users', 'admin.users', __('Users'), 'users', 0, true],
        ['admin.categories', 'admin.categories', __('Categories'), 'grid', 0, true],
        ['admin.bookings', 'admin.bookings*', __('Bookings'), 'calendar', 0, true],
        ['admin.payouts', 'admin.payouts', __('Payouts'), 'wallet', 0, $canPayouts],
        ['admin.reviews', 'admin.reviews', __('Reviews'), 'star', 0, true],
        ['admin.sliders', 'admin.sliders', __('Sliders'), 'image', 0, true],
        ['admin.offers', 'admin.offers', __('Offers'), 'tag', 0, true],
        ['admin.coupons', 'admin.coupons', __('Coupons'), 'ticket', 0, true],
        ['admin.properties', 'admin.properties', __('Properties'), 'building', $pendingProperties, $canSupport],
        ['admin.messages', 'admin.messages', __('Messages'), 'mail', $newMessages, $canSupport],
        ['admin.announcements', 'admin.announcements', __('Announcements'), 'bell', 0, $canSupport],
        ['admin.plans', 'admin.plans', __('Plans'), 'layers', 0, true],
        ['admin.reports', 'admin.reports', __('Reports'), 'chart', 0, true],
        ['admin.roles', 'admin.roles', __('Roles'), 'key', 0, $isFullAdmin],
    ];

    $icons = [
        'home' => 'M3 11.5 12 4l9 7.5M5.5 10v9.5h13V10M10 19.5v-5h4v5',
        'shield' => 'M12 3 5 6v5.5c0 4.2 2.9 7.7 7 9.5 4.1-1.8 7-5.3 7-9.5V6l-7-3Zm-3 8.5 2.2 2.2L15 9.8',
        'users' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm-6 9a6 6 0 0 1 12 0M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.3a6 6 0 0 1 3 5.7',
        'grid' => 'M4 4h6.5v6.5H4zM13.5 4H20v6.5h-6.5zM4 13.5h6.5V20H4zM13.5 13.5H20V20h-6.5z',
        'calendar' => 'M4 6.5h16V20H4zM4 10.5h16M8 3.5v4M16 3.5v4',
        'wallet' => 'M4 7.5A2.5 2.5 0 0 1 6.5 5H19v3M4 7.5V18a2 2 0 0 0 2 2h13.5v-4M4 7.5h15.5V16M16.5 13.5h.01',
        'star' => 'm12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9l-5.2 2.8 1-5.9-4.3-4.1 5.9-.8L12 3.5Z',
        'image' => 'M4 5h16v14H4zM4 16l4.5-4.5L13 16l3-3 4 4M9 9.5h.01',
        'tag' => 'M3.5 12V4.5H11L20.5 14 14 20.5 3.5 12ZM8 8.5h.01',
        'ticket' => 'M4 8a2 2 0 0 0 0 4v0a2 2 0 0 0 0 4v2h16v-2a2 2 0 0 1 0-4v0a2 2 0 0 1 0-4V6H4v2ZM14 6v12',
        'building' => 'M5 20V5l7-2 7 2v15M3 20h18M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10.5 20v-3h3v3',
        'bell' => 'M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9ZM10 20a2 2 0 0 0 4 0',
        'mail' => 'M4 6h16v12H4zM4.5 7l7.5 6 7.5-6',
        'layers' => 'm12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5',
        'chart' => 'M4 20V4M4 20h16M8 16v-4M12 16V8M16 16v-6',
        'key' => 'M14.5 9.5a4 4 0 1 1-1.2-2.9L21 7.2v3h-2v2h-2.5v2.3l-3 .2M8 14.5h.01',
    ];
    $svg = fn (string $name, string $cls = 'ad-ic') => '<svg class="'.$cls.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.($icons[$name] ?? '').'"/></svg>';
    $locales = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $adminLocale) }}" dir="{{ $adminDir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('Back office') }} — BIMYON</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var d = document.documentElement;
                var theme = localStorage.getItem('bimyou_admin_theme');
                if (!theme) theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                d.setAttribute('data-admin-theme', theme);
                if (localStorage.getItem('bimyou_admin_collapsed') === '1') d.setAttribute('data-admin-collapsed', '1');
            } catch (e) { document.documentElement.setAttribute('data-admin-theme', 'light'); }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root { --ad-bg: #F2F5FB; --ad-surface: #FFFFFF; --ad-surface-2: #F7F9FD; --ad-text: #0E1B3D; --ad-muted: #5A6682; --ad-border: #E1E7F3; --ad-accent: #021F94; --ad-gold: #C2A15E; --ad-side-a: #021F94; --ad-side-b: #0B2A9E; --ad-shadow: 0 10px 30px rgba(14, 27, 61, .08); --ad-side-w: 17rem; }
        [data-admin-theme="dark"] { --ad-bg: #0A0F1F; --ad-surface: #131A31; --ad-surface-2: #182140; --ad-text: #E8ECF8; --ad-muted: #9AA6C8; --ad-border: #252F52; --ad-accent: #7C9BFF; --ad-side-a: #0C1533; --ad-side-b: #101C47; --ad-shadow: 0 10px 30px rgba(0, 0, 0, .35); color-scheme: dark; }
        html[data-admin-collapsed="1"] { --ad-side-w: 4.75rem; }
        body.ad { margin: 0; font-family: 'Figtree', ui-sans-serif, system-ui, sans-serif; background: var(--ad-bg); color: var(--ad-text); -webkit-font-smoothing: antialiased; }
        .ad-shell { display: flex; min-height: 100vh; }
        .ad-side { position: sticky; top: 0; align-self: flex-start; display: flex; flex-direction: column; flex: none; width: var(--ad-side-w); height: 100vh; background: linear-gradient(180deg, var(--ad-side-a), var(--ad-side-b)); color: #fff; transition: width .25s ease, transform .25s ease; z-index: 40; overflow: hidden; }
        .ad-brand { display: flex; align-items: center; gap: .75rem; padding: 1.1rem 1.15rem; border-bottom: 1px solid rgba(255, 255, 255, .12); color: #fff; text-decoration: none; min-height: 4.25rem; }
        .ad-brand-mark { display: inline-flex; flex: none; border-radius: .85rem; background: #fff; padding: .35rem; box-shadow: 0 4px 12px rgba(0, 0, 0, .2); }
        .ad-brand-mark img { display: block; width: auto; height: 2rem; }
        .ad-brand-name { font-size: 1.1rem; font-weight: 800; letter-spacing: -.01em; white-space: nowrap; }
        .ad-nav { flex: 1; overflow-y: auto; padding: .85rem .7rem; display: flex; flex-direction: column; gap: .2rem; scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, .25) transparent; }
        .ad-link { position: relative; display: flex; align-items: center; gap: .8rem; padding: .62rem .85rem; border-radius: .8rem; color: rgba(255, 255, 255, .78); font-size: .92rem; font-weight: 600; text-decoration: none; white-space: nowrap; transition: background .2s, color .2s; }
        .ad-link:hover { background: rgba(255, 255, 255, .1); color: #fff; }
        .ad-link.is-active { background: rgba(255, 255, 255, .17); color: #fff; box-shadow: inset 3px 0 0 var(--ad-gold); }
        [dir="rtl"] .ad-link.is-active { box-shadow: inset -3px 0 0 var(--ad-gold); }
        .ad-ic { width: 1.3rem; height: 1.3rem; flex: none; }
        .ad-badge { margin-inline-start: auto; min-width: 1.35rem; padding: 0 .4rem; border-radius: 999px; background: #F5C04D; color: #0E1B3D; font-size: .72rem; font-weight: 800; line-height: 1.35rem; text-align: center; }
        .ad-side-foot { padding: .8rem 1.15rem; border-top: 1px solid rgba(255, 255, 255, .12); font-size: .75rem; color: rgba(255, 255, 255, .55); white-space: nowrap; }
        html[data-admin-collapsed="1"] .ad-brand-name, html[data-admin-collapsed="1"] .ad-label, html[data-admin-collapsed="1"] .ad-side-foot { display: none; }
        html[data-admin-collapsed="1"] .ad-badge { position: absolute; top: .15rem; inset-inline-end: .25rem; min-width: 1.1rem; line-height: 1.1rem; font-size: .65rem; padding: 0 .25rem; }
        html[data-admin-collapsed="1"] .ad-link, html[data-admin-collapsed="1"] .ad-brand { justify-content: center; padding-inline: 0; }
        .ad-body { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .ad-top { position: sticky; top: 0; z-index: 30; display: flex; align-items: center; gap: .6rem; min-height: 4.25rem; padding: .6rem 1.4rem; background: color-mix(in srgb, var(--ad-surface) 92%, transparent); backdrop-filter: blur(10px); border-bottom: 1px solid var(--ad-border); }
        .ad-title { margin: 0 .4rem; font-size: 1.15rem; font-weight: 800; color: var(--ad-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ad-grow { flex: 1; }
        .ad-btn { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; min-width: 2.6rem; padding: 0 .65rem; border: 1px solid var(--ad-border); border-radius: .85rem; background: var(--ad-surface); color: var(--ad-text); font: inherit; font-size: .88rem; font-weight: 700; cursor: pointer; transition: background .2s, border-color .2s, transform .2s; }
        .ad-btn:hover { background: var(--ad-surface-2); border-color: var(--ad-gold); }
        .ad-btn:focus-visible { outline: 3px solid var(--ad-gold); outline-offset: 2px; }
        .ad-btn .ad-ic { width: 1.25rem; height: 1.25rem; }
        .ad-only-collapsed-icon, .ad-only-mobile { display: none; }
        .ad-sun { display: none; }
        [data-admin-theme="dark"] .ad-sun { display: inline; }
        [data-admin-theme="dark"] .ad-moon { display: none; }
        .ad-fs-exit { display: none; }
        .ad-is-full .ad-fs-exit { display: inline; }
        .ad-is-full .ad-fs-enter { display: none; }
        .ad-menu { position: relative; }
        .ad-pop { position: absolute; top: calc(100% + .5rem); inset-inline-end: 0; min-width: 13rem; padding: .4rem; border: 1px solid var(--ad-border); border-radius: 1rem; background: var(--ad-surface); box-shadow: var(--ad-shadow); z-index: 60; }
        .ad-pop[hidden] { display: none; }
        .ad-pop a, .ad-pop button.ad-item { display: flex; align-items: center; gap: .6rem; width: 100%; padding: .6rem .8rem; border: 0; border-radius: .7rem; background: transparent; color: var(--ad-text); font: inherit; font-size: .9rem; font-weight: 600; text-align: start; text-decoration: none; cursor: pointer; }
        .ad-pop a:hover, .ad-pop button.ad-item:hover { background: var(--ad-surface-2); }
        .ad-pop .is-current { color: var(--ad-accent); font-weight: 800; }
        .ad-pop .is-current::after { content: "✓"; margin-inline-start: auto; }
        .ad-user { display: flex; align-items: center; gap: .6rem; padding: .35rem .5rem .35rem .35rem; }
        .ad-avatar img { display: block; width: 100%; height: 100%; border-radius: inherit; object-fit: cover; }
        .ad-avatar { display: inline-flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; border-radius: 50%; background: linear-gradient(135deg, #E8C878, #C2A15E); color: #0E1B3D; font-weight: 800; font-size: .95rem; }
        .ad-user-name { max-width: 9rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ad-pop-head { padding: .7rem .8rem .6rem; border-bottom: 1px solid var(--ad-border); margin-bottom: .3rem; }
        .ad-pop-head b { display: block; font-size: .95rem; color: var(--ad-text); }
        .ad-pop-head span { display: block; margin-top: .1rem; font-size: .8rem; color: var(--ad-muted); overflow-wrap: anywhere; }
        .ad-role { display: inline-block; margin-top: .4rem; padding: .1rem .55rem; border-radius: 999px; background: color-mix(in srgb, var(--ad-accent) 14%, transparent); color: var(--ad-accent); font-size: .72rem; font-weight: 800; }
        .ad-main { flex: 1; min-width: 0; padding: 1.6rem 1.6rem 3rem; }
        .ad-flash { margin-bottom: 1rem; padding: .8rem 1rem; border: 1px solid #BBE5C8; border-radius: .9rem; background: #ECFAF1; color: #17653A; font-size: .9rem; }
        .ad-scrim { display: none; }
        @media (max-width: 960px) {
            .ad-side { position: fixed; inset-block: 0; inset-inline-start: 0; width: 17rem; transform: translateX(-100%); box-shadow: 0 0 40px rgba(0, 0, 0, .35); }
            [dir="rtl"] .ad-side { transform: translateX(100%); }
            html[data-admin-collapsed="1"] .ad-brand-name, html[data-admin-collapsed="1"] .ad-label, html[data-admin-collapsed="1"] .ad-side-foot { display: revert; }
            html[data-admin-collapsed="1"] .ad-link, html[data-admin-collapsed="1"] .ad-brand { justify-content: flex-start; padding-inline: .85rem; }
            .ad-open .ad-side { transform: none; }
            .ad-open .ad-scrim { display: block; position: fixed; inset: 0; background: rgba(5, 10, 30, .55); z-index: 35; }
            .ad-main { padding: 1.1rem 1rem 2.5rem; }
            .ad-top { padding-inline: .8rem; }
            .ad-user-name, .ad-fs { display: none; }
        }
        /* Shared building blocks of the back-office pages (ap- = admin page). */
        .ap { max-width: 80rem; margin-inline: auto; }
        .ap-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
        .ap-h { margin: 0; font-size: 1.5rem; font-weight: 800; letter-spacing: -.01em; color: var(--ad-text); }
        .ap-sub { margin: .25rem 0 0; font-size: .9rem; color: var(--ad-muted); }
        .ap-tools { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; }
        .ap-btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; min-height: 2.5rem; padding: .5rem 1rem; border: 1px solid transparent; border-radius: .8rem; font: inherit; font-size: .88rem; font-weight: 700; line-height: 1.2; text-decoration: none; cursor: pointer; transition: background .2s, border-color .2s, transform .15s, box-shadow .2s; }
        .ap-btn:focus-visible { outline: 3px solid var(--ad-gold); outline-offset: 2px; }
        .ap-btn:disabled { opacity: .55; cursor: not-allowed; }
        .ap-btn svg { width: 1.1rem; height: 1.1rem; flex: none; }
        .ap-primary { background: linear-gradient(135deg, #1B3FCF, #021F94); color: #fff; box-shadow: 0 6px 16px rgba(2, 31, 148, .25); }
        .ap-primary:hover { transform: translateY(-1px); box-shadow: 0 10px 22px rgba(2, 31, 148, .3); }
        [data-admin-theme="dark"] .ap-primary { background: linear-gradient(135deg, #5C7DFF, #3555E0); }
        .ap-ghost { background: var(--ad-surface); border-color: var(--ad-border); color: var(--ad-text); }
        .ap-ghost:hover { background: var(--ad-surface-2); border-color: var(--ad-gold); }
        .ap-danger { background: #FEECEC; border-color: #F7C9C9; color: #B42318; }
        .ap-danger:hover { background: #FBD9D9; }
        [data-admin-theme="dark"] .ap-danger { background: #3A1B1F; border-color: #6B2A31; color: #FF9E9E; }
        .ap-ok { background: #E8F7EE; border-color: #BBE5C8; color: #17653A; }
        .ap-ok:hover { background: #D5F0DF; }
        [data-admin-theme="dark"] .ap-ok { background: #12301F; border-color: #1F5A38; color: #A8E6C1; }
        .ap-sm { min-height: 2rem; padding: .25rem .65rem; border-radius: .6rem; font-size: .8rem; }
        .ap-filterbox { position: relative; }
        .ap-filter-now { padding: .1rem .55rem; border-radius: 999px; background: var(--ad-surface-2); color: var(--ad-muted); font-size: .78rem; font-weight: 700; }
        .ap-filter-badge { min-width: 1.35rem; padding: .05rem .4rem; border-radius: 999px; background: var(--ad-accent); color: #fff; font-size: .74rem; font-weight: 800; text-align: center; }
        [data-admin-theme="dark"] .ap-filter-badge { color: #0A0F1F; }
        .ap-filterpop { position: absolute; top: calc(100% + .5rem); inset-inline-end: 0; z-index: 40; display: grid; gap: 1rem; width: min(22rem, calc(100vw - 2rem)); padding: 1.1rem; border: 1px solid var(--ad-border); border-radius: 1.1rem; background: var(--ad-surface); box-shadow: 0 20px 50px rgba(5, 10, 30, .22); }
        .ap-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
        .ap-chip { min-height: 2.2rem; padding: 0 .85rem; border: 1px solid var(--ad-border); border-radius: 999px; background: var(--ad-surface); color: var(--ad-text); font: inherit; font-size: .82rem; font-weight: 700; cursor: pointer; }
        .ap-chip.is-on { border-color: var(--ad-accent); background: var(--ad-accent); color: #fff; }
        [data-admin-theme="dark"] .ap-chip.is-on { color: #0A0F1F; }
        .ap-range { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: .4rem; }
        .ap-range .ap-input { min-width: 0; padding-inline: .5rem; }
        .ap-filterpop-foot { display: flex; justify-content: flex-end; gap: .5rem; padding-top: .2rem; }
        [x-cloak] { display: none !important; }
        .ap-seg { display: inline-flex; padding: .2rem; border: 1px solid var(--ad-border); border-radius: .9rem; background: var(--ad-surface); }
        .ap-seg button { min-height: 2rem; padding: 0 .85rem; border: 0; border-radius: .7rem; background: transparent; color: var(--ad-muted); font: inherit; font-size: .82rem; font-weight: 700; cursor: pointer; }
        .ap-seg button.is-on { background: var(--ad-accent); color: #fff; }
        [data-admin-theme="dark"] .ap-seg button.is-on { color: #0A0F1F; }
        .ap-card { padding: 1.15rem 1.25rem; border: 1px solid var(--ad-border); border-radius: 1.1rem; background: var(--ad-surface); box-shadow: 0 1px 2px rgba(14, 27, 61, .04); }
        .ap-card h3 { margin: 0 0 .15rem; font-size: 1rem; font-weight: 800; color: var(--ad-text); }
        .ap-card .ap-sub { margin-top: 0; margin-bottom: .8rem; font-size: .8rem; }
        .ap-grid { display: grid; gap: 1rem; margin-bottom: 1rem; }
        .ap-g4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .ap-g3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .ap-g2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ap-g21 { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
        @media (max-width: 1180px) { .ap-g4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ap-g21, .ap-g3 { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 640px) { .ap-g4, .ap-g2 { grid-template-columns: minmax(0, 1fr); } }
        .ap-kpi { position: relative; overflow: hidden; }
        .ap-kpi-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
        .ap-kpi-label { font-size: .82rem; font-weight: 700; color: var(--ad-muted); }
        .ap-kpi-ic { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: .8rem; background: color-mix(in srgb, var(--ad-accent) 12%, transparent); color: var(--ad-accent); }
        .ap-kpi-ic svg { width: 1.2rem; height: 1.2rem; }
        .ap-kpi-val { margin-top: .5rem; font-size: 1.75rem; font-weight: 800; letter-spacing: -.02em; color: var(--ad-text); line-height: 1.15; }
        .ap-kpi-foot { display: flex; align-items: center; gap: .5rem; margin-top: .35rem; font-size: .78rem; color: var(--ad-muted); }
        .ap-delta { display: inline-flex; align-items: center; padding: .05rem .45rem; border-radius: 999px; font-weight: 800; }
        .ap-up { background: #E8F7EE; color: #17653A; }
        .ap-down { background: #FEECEC; color: #B42318; }
        .ap-flat { background: var(--ad-surface-2); color: var(--ad-muted); }
        [data-admin-theme="dark"] .ap-up { background: #12301F; color: #A8E6C1; }
        [data-admin-theme="dark"] .ap-down { background: #3A1B1F; color: #FF9E9E; }
        .ap-spark { display: block; width: 100%; height: 2.4rem; margin-top: .5rem; }
        .ap-chart { display: block; width: 100%; height: 13rem; overflow: visible; }
        .ap-axis { display: flex; justify-content: space-between; margin-top: .35rem; font-size: .72rem; color: var(--ad-muted); }
        .ap-gridline { stroke: var(--ad-border); stroke-width: 1; stroke-dasharray: 3 4; vector-effect: non-scaling-stroke; }
        .ap-line { fill: none; stroke: var(--ad-accent); stroke-width: 2.4; stroke-linejoin: round; stroke-linecap: round; vector-effect: non-scaling-stroke; }
        .ap-area { fill: color-mix(in srgb, var(--ad-accent) 16%, transparent); stroke: none; }
        .ap-bar-a { fill: var(--ad-accent); }
        .ap-bar-b { fill: var(--ad-gold); }
        .ap-legend { display: flex; flex-wrap: wrap; gap: .4rem 1rem; margin-top: .6rem; font-size: .78rem; color: var(--ad-muted); }
        .ap-legend i { display: inline-block; width: .7rem; height: .7rem; margin-inline-end: .35rem; border-radius: .2rem; vertical-align: -.05rem; }
        .ap-donut-wrap { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 1rem; }
        .ap-donut { width: 9.5rem; height: 9.5rem; flex: none; }
        .ap-donut circle { fill: none; stroke-width: 22; transform: rotate(-90deg); transform-origin: 0 0; }
        .ap-donut-track { stroke: var(--ad-border); }
        .ap-donut-num { font-size: 1.6rem; font-weight: 800; fill: var(--ad-text); text-anchor: middle; dominant-baseline: central; }
        .ap-donut-lbl { font-size: .62rem; fill: var(--ad-muted); text-anchor: middle; }
        .ap-keylist { display: grid; gap: .35rem; font-size: .82rem; color: var(--ad-text); }
        .ap-keylist span { display: flex; align-items: center; gap: .45rem; }
        .ap-keylist b { margin-inline-start: auto; font-weight: 800; padding-inline-start: .8rem; }
        .ap-keylist i { width: .7rem; height: .7rem; border-radius: .2rem; flex: none; }
        .ap-hbar { display: grid; gap: .65rem; }
        .ap-hbar-row { display: grid; gap: .25rem; font-size: .82rem; color: var(--ad-text); }
        .ap-hbar-row div:first-child { display: flex; justify-content: space-between; gap: .5rem; font-weight: 600; }
        .ap-hbar-track { height: .55rem; border-radius: 999px; background: var(--ad-surface-2); overflow: hidden; }
        .ap-hbar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--ad-accent), var(--ad-gold)); }
        .ap-todo { display: grid; gap: .5rem; }
        .ap-todo a { display: flex; align-items: center; justify-content: space-between; gap: .6rem; padding: .65rem .85rem; border: 1px solid var(--ad-border); border-radius: .85rem; background: var(--ad-surface-2); color: var(--ad-text); font-size: .88rem; font-weight: 700; text-decoration: none; transition: border-color .2s, transform .15s; }
        .ap-todo a:hover { border-color: var(--ad-gold); transform: translateY(-1px); }
        .ap-todo .ap-count { min-width: 1.7rem; padding: .05rem .5rem; border-radius: 999px; background: #F5C04D; color: #0E1B3D; font-size: .78rem; font-weight: 800; text-align: center; }
        .ap-todo .ap-count.is-zero { background: var(--ad-border); color: var(--ad-muted); }
        .ap-empty { padding: 1.5rem; text-align: center; color: var(--ad-muted); font-size: .9rem; }
        .ap-tablewrap { overflow-x: auto; border: 1px solid var(--ad-border); border-radius: 1.1rem; background: var(--ad-surface); }
        .ap-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        .ap-table th { padding: .75rem 1rem; background: var(--ad-surface-2); color: var(--ad-muted); font-size: .75rem; font-weight: 800; letter-spacing: .04em; text-align: start; text-transform: uppercase; white-space: nowrap; }
        .ap-table td { padding: .75rem 1rem; border-top: 1px solid var(--ad-border); color: var(--ad-text); vertical-align: middle; }
        .ap-table tbody tr:hover { background: color-mix(in srgb, var(--ad-accent) 5%, transparent); }
        .ap-nowrap { white-space: nowrap; }
        .ap-table td .ap-usercell { display: flex; align-items: center; gap: .7rem; min-width: 14rem; }
        .ap-avatar-sm { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 2.2rem; height: 2.2rem; border-radius: 50%; background: linear-gradient(135deg, #E8C878, #C2A15E); color: #0E1B3D; font-size: .85rem; font-weight: 800; }
        .ap-usercell-text { display: grid; min-width: 0; line-height: 1.3; }
        .ap-usercell-text strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ap-usercell-text .ap-muted { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .8rem; }
        .ap-icons { display: inline-flex; align-items: center; justify-content: flex-end; gap: .3rem; }
        .ap-ic { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; padding: 0; border: 1px solid var(--ad-border); border-radius: .7rem; background: var(--ad-surface); color: var(--ad-text); cursor: pointer; transition: background .15s, border-color .15s, color .15s; }
        .ap-ic svg { width: 1.1rem; height: 1.1rem; }
        .ap-ic:hover { background: var(--ad-surface-2); border-color: var(--ad-accent); color: var(--ad-accent); }
        .ap-ic:focus-visible { outline: 3px solid var(--ad-gold); outline-offset: 2px; }
        .ap-ic-danger { color: #B42318; border-color: #F7C9C9; background: #FEF4F4; }
        .ap-ic-danger:hover { background: #FBD9D9; border-color: #E9A0A0; color: #8E1B12; }
        .ap-ic-warn { color: #8A5A00; border-color: #F2DDA6; background: #FFF9E8; }
        .ap-ic-warn:hover { background: #FFF0C2; border-color: #E8C878; color: #6B4600; }
        .ap-ic-ok { color: #17653A; border-color: #BBE5C8; background: #E8F7EE; }
        .ap-ic-ok:hover { background: #D5F0DF; border-color: #8FD3A8; color: #0F4A2A; }
        [data-admin-theme="dark"] .ap-ic-danger { color: #FF9E9E; border-color: #6B2A31; background: #3A1B1F; }
        [data-admin-theme="dark"] .ap-ic-warn { color: #FFD27A; border-color: #6B5320; background: #3A2F10; }
        [data-admin-theme="dark"] .ap-ic-ok { color: #A8E6C1; border-color: #1F5A3A; background: #12301F; }
        .ap-table .ap-actions { text-align: end; white-space: nowrap; }
        .ap-table .ap-actions .ap-btn { margin-inline-start: .25rem; }
        .ap-muted { color: var(--ad-muted); }
        .ap-pill { display: inline-flex; padding: .1rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 800; }
        .ap-pill-ok { background: #E8F7EE; color: #17653A; }
        .ap-pill-bad { background: #FEECEC; color: #B42318; }
        .ap-pill-warn { background: #FFF4D6; color: #8A5A00; }
        .ap-pill-info { background: #E6EEFF; color: #1B3FCF; }
        .ap-pill-mute { background: var(--ad-surface-2); color: var(--ad-muted); }
        [data-admin-theme="dark"] .ap-pill-ok { background: #12301F; color: #A8E6C1; }
        [data-admin-theme="dark"] .ap-pill-bad { background: #3A1B1F; color: #FF9E9E; }
        [data-admin-theme="dark"] .ap-pill-warn { background: #3A2F10; color: #FFD27A; }
        [data-admin-theme="dark"] .ap-pill-info { background: #1B2650; color: #9DB5FF; }
        .ap-filters { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; margin-bottom: 1rem; }
        .ap-input, .ap-select, .ap-textarea { box-sizing: border-box; min-height: 2.75rem; padding: .5rem .8rem; line-height: 1.4; border: 1px solid var(--ad-border); border-radius: .75rem; background: var(--ad-surface); color: var(--ad-text); font: inherit; font-size: .9rem; }
        .ap-input:focus, .ap-select:focus, .ap-textarea:focus { outline: 3px solid color-mix(in srgb, var(--ad-accent) 35%, transparent); border-color: var(--ad-accent); }
        .ap-input, .ap-select { height: 2.75rem; -webkit-appearance: none; appearance: none; }
        .ap-input[type=file] { height: auto; padding: .55rem .8rem; }
        .ap-select { min-width: 11rem; padding-inline-end: 2.2rem; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1.5 6 6.5l5-5' fill='none' stroke='%236B7690' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .85rem center; }
        [dir=rtl] .ap-select { background-position: left .85rem center; }
        .ap-field .ap-select { min-width: 0; }
        .ap-search { flex: 1 1 14rem; max-width: 22rem; }
        .ap-field { display: grid; gap: .3rem; }
        .ap-field label { font-size: .82rem; font-weight: 700; color: var(--ad-text); }
        .ap-field .ap-input, .ap-field .ap-select, .ap-field .ap-textarea { width: 100%; }
        .ap-err { font-size: .8rem; color: #B42318; }
        [data-admin-theme="dark"] .ap-err { color: #FF9E9E; }
        .ap-hint { font-size: .78rem; color: var(--ad-muted); }
        .ap-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .9rem 1rem; align-items: start; }
        .ap-form .ap-wide { grid-column: 1 / -1; }
        @media (max-width: 640px) { .ap-form { grid-template-columns: minmax(0, 1fr); } }
        .ap-overlay { position: fixed; inset: 0; z-index: 80; display: flex; align-items: flex-start; justify-content: center; padding: 4vh 1rem; overflow-y: auto; background: rgba(5, 10, 30, .6); backdrop-filter: blur(3px); }
        .ap-modal { width: 100%; max-width: 38rem; padding: 1.4rem; border: 1px solid var(--ad-border); border-radius: 1.3rem; background: var(--ad-surface); box-shadow: 0 30px 80px rgba(0, 0, 0, .35); }
        .ap-modal h3 { margin: 0 0 1rem; font-size: 1.2rem; font-weight: 800; color: var(--ad-text); }
        .ap-modal-foot { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .6rem; margin-top: 1.2rem; }
        .ap-note { margin-bottom: 1rem; padding: .8rem 1rem; border: 1px solid var(--ad-border); border-radius: .9rem; background: var(--ad-surface-2); color: var(--ad-text); font-size: .88rem; }
        .ap-note ul { margin: .4rem 0 0; padding-inline-start: 1.1rem; }
        .ap-note-bad { border-color: #F7C9C9; background: #FEF4F4; color: #8E1B12; }
        [data-admin-theme="dark"] .ap-note-bad { border-color: #6B2A31; background: #2B1519; color: #FFB4B4; }
        .ap-pager { margin-top: 1rem; }
        .ap-count-line { margin: .6rem 0 0; font-size: .8rem; color: var(--ad-muted); }
        @media (prefers-reduced-motion: reduce) { .ap-btn, .ap-todo a { transition: none; } }
        /* Dark mode for the pages built with the older utility classes. */
        [data-admin-theme="dark"] .ad-main .bg-white, [data-admin-theme="dark"] .ad-main .card { background-color: var(--ad-surface) !important; }
        [data-admin-theme="dark"] .ad-main .bg-gray-50, [data-admin-theme="dark"] .ad-main .bg-gray-100, [data-admin-theme="dark"] .ad-main thead { background-color: var(--ad-surface-2) !important; }
        [data-admin-theme="dark"] .ad-main .text-gray-900, [data-admin-theme="dark"] .ad-main .text-gray-800, [data-admin-theme="dark"] .ad-main .text-gray-700 { color: var(--ad-text) !important; }
        [data-admin-theme="dark"] .ad-main .text-gray-600, [data-admin-theme="dark"] .ad-main .text-gray-500, [data-admin-theme="dark"] .ad-main .text-gray-400 { color: var(--ad-muted) !important; }
        [data-admin-theme="dark"] .ad-main .text-imperial-blue { color: var(--ad-accent) !important; }
        [data-admin-theme="dark"] .ad-main .border-gray-100, [data-admin-theme="dark"] .ad-main .border-gray-200, [data-admin-theme="dark"] .ad-main .border-gray-300, [data-admin-theme="dark"] .ad-main .divide-gray-100 > * + *, [data-admin-theme="dark"] .ad-main .divide-gray-200 > * + * { border-color: var(--ad-border) !important; }
        [data-admin-theme="dark"] .ad-main input, [data-admin-theme="dark"] .ad-main select, [data-admin-theme="dark"] .ad-main textarea { background-color: var(--ad-surface-2); color: var(--ad-text); border-color: var(--ad-border); }
        [data-admin-theme="dark"] .ad-main a:not([class*="bg-"]):not(.btn) { color: var(--ad-accent); }
        [data-admin-theme="dark"] .ad-flash { background: #12301F; border-color: #1F5A38; color: #A8E6C1; }
        @media (prefers-reduced-motion: reduce) { .ad-side, .ad-btn, .ad-link { transition: none; } }
    </style>
    @livewireStyles
</head>
<body class="ad">
    <div class="ad-shell" id="ad-shell">
        <aside class="ad-side" id="ad-side" aria-label="{{ __('Menu') }}">
            <a href="{{ route('admin.dashboard') }}" class="ad-brand" aria-label="BIMYON Admin">
                <span class="ad-brand-mark"><img src="{{ asset('images/logo_mark.png') }}" alt="" width="40" height="36"></span>
                <span class="ad-brand-name">BIMYON Admin</span>
            </a>
            <nav class="ad-nav">
                @foreach ($nav as [$route, $pattern, $label, $icon, $badge, $visible])
                    @continue (! $visible)
                    <a href="{{ route($route) }}" class="ad-link {{ request()->routeIs($pattern) ? 'is-active' : '' }}" title="{{ $label }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                        {!! $svg($icon) !!}
                        <span class="ad-label">{{ $label }}</span>
                        @if ($badge > 0)<span class="ad-badge">{{ $badge }}</span>@endif
                    </a>
                @endforeach
            </nav>
            <div class="ad-side-foot">{{ __('Back office') }} · BIMYON</div>
        </aside>
        <div class="ad-scrim" id="ad-scrim" aria-hidden="true"></div>
        <div class="ad-body">
            <header class="ad-top">
                <button type="button" class="ad-btn" id="ad-toggle" aria-label="{{ __('Collapse menu') }}" data-collapse="{{ __('Collapse menu') }}" data-expand="{{ __('Expand menu') }}">
                    <svg class="ad-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <h1 class="ad-title">{{ $title ?? __('Back office') }}</h1>
                <span class="ad-grow"></span>
                <button type="button" class="ad-btn ad-fs" id="ad-fullscreen" aria-label="{{ __('Full screen') }}" title="{{ __('Full screen') }}">
                    <svg class="ad-ic ad-fs-enter" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
                    <svg class="ad-ic ad-fs-exit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>
                </button>
                <button type="button" class="ad-btn" id="ad-theme" aria-label="{{ __('Dark mode') }}" title="{{ __('Dark mode') }}">
                    <svg class="ad-ic ad-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5Z"/></svg>
                    <svg class="ad-ic ad-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/></svg>
                </button>
                <div class="ad-menu" data-menu>
                    <button type="button" class="ad-btn" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Language') }}">
                        <svg class="ad-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.6 4 5.6 4 9s-1.4 6.4-4 9c-2.6-2.6-4-5.6-4-9s1.4-6.4 4-9Z"/></svg>
                        <span>{{ strtoupper($adminLocale) }}</span>
                    </button>
                    <div class="ad-pop" hidden>
                        @foreach ($locales as $code => $name)
                            <a href="{{ route('admin.language', $code) }}" class="{{ $code === $adminLocale ? 'is-current' : '' }}" lang="{{ $code }}">{{ $name }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="ad-menu" data-menu>
                    <button type="button" class="ad-btn ad-user" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Account') }}">
                        <span class="ad-avatar">@if ($adminAvatar)<img src="{{ $adminAvatar }}" alt="">@else{{ $initial }}@endif</span>
                        <span class="ad-user-name">{{ $adminUser?->name }}</span>
                    </button>
                    <div class="ad-pop" hidden>
                        <div class="ad-pop-head">
                            <b>{{ $adminUser?->name }}</b>
                            <span>{{ $adminUser?->email }}</span>
                            <span class="ad-role">{{ $roleLabel }}</span>
                        </div>
                        <a href="{{ route('admin.account') }}">{{ __('My account') }}</a>
                        <a href="{{ url('/') }}" target="_blank" rel="noopener">{{ __('View website') }}</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="ad-item">{{ __('Sign out') }}</button>
                        </form>
                    </div>
                </div>
            </header>
            <main class="ad-main">
                @if (session('status'))
                    <div class="ad-flash" role="status">{{ session('status') }}</div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
    <script>
        (function () {
            var root = document.documentElement;
            var shell = document.getElementById('ad-shell');
            var toggle = document.getElementById('ad-toggle');
            var scrim = document.getElementById('ad-scrim');
            var mobile = window.matchMedia('(max-width: 960px)');
            function store(key, value) { try { localStorage.setItem(key, value); } catch (e) {} }
            function syncToggleLabel() {
                var collapsed = root.getAttribute('data-admin-collapsed') === '1';
                var label = collapsed ? toggle.dataset.expand : toggle.dataset.collapse;
                toggle.setAttribute('aria-label', label);
                toggle.setAttribute('title', label);
            }
            toggle.addEventListener('click', function () {
                if (mobile.matches) { shell.classList.toggle('ad-open'); return; }
                var on = root.getAttribute('data-admin-collapsed') !== '1';
                if (on) root.setAttribute('data-admin-collapsed', '1'); else root.removeAttribute('data-admin-collapsed');
                store('bimyou_admin_collapsed', on ? '1' : '0');
                syncToggleLabel();
            });
            scrim.addEventListener('click', function () { shell.classList.remove('ad-open'); });
            syncToggleLabel();

            document.getElementById('ad-theme').addEventListener('click', function () {
                var next = root.getAttribute('data-admin-theme') === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-admin-theme', next);
                store('bimyou_admin_theme', next);
            });

            var fs = document.getElementById('ad-fullscreen');
            if (fs) {
                if (!document.documentElement.requestFullscreen) { fs.style.display = 'none'; }
                fs.addEventListener('click', function () {
                    if (document.fullscreenElement) { document.exitFullscreen(); } else { document.documentElement.requestFullscreen().catch(function () {}); }
                });
                document.addEventListener('fullscreenchange', function () { root.classList.toggle('ad-is-full', !!document.fullscreenElement); });
            }

            var menus = [].slice.call(document.querySelectorAll('[data-menu]'));
            function closeAll(except) {
                menus.forEach(function (m) {
                    if (m === except) return;
                    m.querySelector('.ad-pop').hidden = true;
                    m.querySelector('[data-menu-btn]').setAttribute('aria-expanded', 'false');
                });
            }
            menus.forEach(function (m) {
                var btn = m.querySelector('[data-menu-btn]');
                var pop = m.querySelector('.ad-pop');
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    closeAll(m);
                    pop.hidden = !pop.hidden;
                    btn.setAttribute('aria-expanded', pop.hidden ? 'false' : 'true');
                });
            });
            document.addEventListener('click', function () { closeAll(null); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeAll(null); shell.classList.remove('ad-open'); } });
        })();
    </script>
@include('public.partials.password-toggle')
</body>
</html>
