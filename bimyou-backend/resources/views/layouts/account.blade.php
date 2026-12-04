@php
    use App\Support\AccountUi as Ui;
    use App\Support\Uploads;

    $acUser = auth()->user();
    $isPro = $acUser?->role === \App\Enums\UserRole::Tradesperson;
    $isAgent = $acUser?->role === \App\Enums\UserRole::Agent;
    $unread = $acUser ? $acUser->appNotifications()->whereNull('read_at')->count() : 0;
    $latest = $acUser ? $acUser->appNotifications()->latest()->limit(6)->get() : collect();
    $acAvatar = Uploads::url($acUser?->avatar_path);
    $acInitial = mb_strtoupper(mb_substr((string) ($acUser?->name ?? 'B'), 0, 1));
    $locale = app()->getLocale();
    $locales = ['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'];
    $groups = $acUser ? Ui::nav($acUser, $unread) : [];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) — BIMYON</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('bimyou_account_theme');
                if (t === 'dark') { document.documentElement.setAttribute('data-ac-theme', 'dark'); }
            } catch (e) {}
        })();
    </script>
    @include('account.partials.styles')
</head>
<body class="ac-body">
<div class="ac-shell" id="ac-shell">
    <aside class="ac-side" id="ac-side" aria-label="{{ __('Main navigation') }}">
        <a href="{{ route('dashboard') }}" class="ac-brand">
            <img src="{{ asset('images/logo_mark.png') }}" alt="" width="42" height="42">
            <b>BIMYON</b>
        </a>
        <nav class="ac-nav">
            @foreach ($groups as $group)
                <p class="ac-nav-title">{{ $group['title'] }}</p>
                @foreach ($group['items'] as $item)
                    <a href="{{ route($item['route']) }}" class="ac-link {{ request()->routeIs(...(array) $item['match']) ? 'is-on' : '' }}" title="{{ $item['label'] }}" @if (request()->routeIs(...(array) $item['match'])) aria-current="page" @endif>
                        {!! Ui::icon($item['icon']) !!}
                        <span>{{ $item['label'] }}</span>
                        @if (($item['badge'] ?? 0) > 0)<span class="ac-badge">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>@endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="ac-side-foot">{{ $isAgent ? __('Real estate agent space') : ($isPro ? __('Professional space') : __('Client space')) }} · BIMYON</div>
    </aside>
    <div class="ac-scrim" id="ac-scrim"></div>

    <div class="ac-main">
        <header class="ac-top">
            <button type="button" class="ac-ib ac-burger" id="ac-burger" aria-label="{{ __('Open the menu') }}">{!! Ui::icon('menu') !!}</button>
            <button type="button" class="ac-ib ac-collapse" id="ac-collapse" aria-label="{{ __('Collapse the menu') }}">{!! Ui::icon('collapse') !!}</button>
            <h1>@yield('account_title', __('Dashboard'))</h1>

            <button type="button" class="ac-ib" id="ac-full" aria-label="{{ __('Full screen') }}" title="{{ __('Full screen') }}">{!! Ui::icon('expand') !!}</button>
            <button type="button" class="ac-ib" id="ac-theme" aria-label="{{ __('Dark mode') }}" title="{{ __('Dark mode') }}"><span data-ac-moon>{!! Ui::icon('moon') !!}</span><span data-ac-sun hidden>{!! Ui::icon('sun') !!}</span></button>

            <div class="ac-menu" data-menu>
                <button type="button" class="ac-ib" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Language') }}">
                    {!! Ui::icon('globe') !!}<span class="ac-lang-name">{{ strtoupper($locale) }}</span>
                </button>
                <div class="ac-pop" hidden>
                    @foreach ($locales as $code => $name)
                        <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" class="{{ $code === $locale ? 'is-current' : '' }}">{{ $name }}</a>
                    @endforeach
                </div>
            </div>

            <div class="ac-menu" data-menu>
                <button type="button" class="ac-ib" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Notifications') }}">
                    {!! Ui::icon('bell') !!}
                    @if ($unread > 0)<span class="ac-dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                </button>
                <div class="ac-pop ac-pop-notif" hidden>
                    <div class="ac-pop-head"><b>{{ __('Notifications') }}</b><span>{{ $unread > 0 ? __(':count unread', ['count' => $unread]) : __('You are all caught up.') }}</span></div>
                    @forelse ($latest as $n)
                        @php $d = Ui::describe($n); @endphp
                        <a href="{{ $d['url'] ?? route('dash.notifications') }}" class="ac-n {{ $n->read_at ? '' : 'is-new' }}">
                            <b>{{ $d['title'] }}</b>
                            @if ($d['body'] !== '')<span>{{ \Illuminate\Support\Str::limit($d['body'], 90) }}</span>@endif
                            <span>{{ $n->created_at?->diffForHumans() }}</span>
                        </a>
                    @empty
                        <p class="ac-muted" style="padding: .8rem">{{ __('No notifications yet.') }}</p>
                    @endforelse
                    <a href="{{ route('dash.notifications') }}" style="justify-content: center; color: var(--ac-accent)">{{ __('See all notifications') }}</a>
                </div>
            </div>

            <div class="ac-menu" data-menu>
                <button type="button" class="ac-ib ac-user" data-menu-btn aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Account') }}">
                    <span class="ac-avatar">@if ($acAvatar)<img src="{{ $acAvatar }}" alt="">@else{{ $acInitial }}@endif</span>
                    <span class="ac-user-name">{{ \Illuminate\Support\Str::limit((string) $acUser?->name, 18) }}</span>
                </button>
                <div class="ac-pop" hidden>
                    <div class="ac-pop-head"><b>{{ $acUser?->name }}</b><span>{{ $acUser?->email ?? $acUser?->phone }}</span></div>
                    <a href="{{ route('account.spaces') }}">{!! Ui::icon('swap') !!}{{ __('Switch space') }}</a>
                    <a href="{{ route('dash.settings') }}">{!! Ui::icon('settings') !!}{{ __('Settings') }}</a>
                    <a href="{{ route('account') }}">{!! Ui::icon('user') !!}{{ __('Account details') }}</a>
                    <a href="{{ route('home') }}">{!! Ui::icon('home') !!}{{ __('View website') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="ac-item">{!! Ui::icon('logout') !!}{{ __('Sign out') }}</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="ac-content">
            @if (session('status'))
                <div class="ac-flash" role="status">{{ __((string) session('status')) }}</div>
            @endif
            @if ($errors->any() && ! isset($hideErrorSummary))
                <div class="ac-flash ac-flash-bad" role="alert">{{ __('Please check the highlighted fields.') }}</div>
            @endif
            @yield('account_content')
        </main>
    </div>
</div>

<script>
(function () {
    var shell = document.getElementById('ac-shell');
    var root = document.documentElement;
    function store(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
    function read(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }

    if (read('bimyou_account_collapsed') === '1' && window.innerWidth > 860) { shell.classList.add('is-collapsed'); }
    document.getElementById('ac-collapse').addEventListener('click', function () {
        var on = shell.classList.toggle('is-collapsed');
        store('bimyou_account_collapsed', on ? '1' : '0');
    });
    document.getElementById('ac-burger').addEventListener('click', function () { shell.classList.add('is-open'); });
    document.getElementById('ac-scrim').addEventListener('click', function () { shell.classList.remove('is-open'); });

    var full = document.getElementById('ac-full');
    full.addEventListener('click', function () {
        if (!document.fullscreenElement) {
            (root.requestFullscreen || root.webkitRequestFullscreen || function () {}).call(root);
        } else {
            (document.exitFullscreen || document.webkitExitFullscreen || function () {}).call(document);
        }
    });
    if (!root.requestFullscreen && !root.webkitRequestFullscreen) { full.hidden = true; }

    var theme = document.getElementById('ac-theme');
    function paintTheme() {
        var dark = root.getAttribute('data-ac-theme') === 'dark';
        theme.querySelector('[data-ac-moon]').hidden = dark;
        theme.querySelector('[data-ac-sun]').hidden = !dark;
        theme.setAttribute('aria-pressed', dark ? 'true' : 'false');
    }
    theme.addEventListener('click', function () {
        var dark = root.getAttribute('data-ac-theme') === 'dark';
        if (dark) { root.removeAttribute('data-ac-theme'); store('bimyou_account_theme', 'light'); } else { root.setAttribute('data-ac-theme', 'dark'); store('bimyou_account_theme', 'dark'); }
        paintTheme();
    });
    paintTheme();

    var menus = document.querySelectorAll('[data-menu]');
    function closeAll(except) {
        menus.forEach(function (m) {
            if (m === except) { return; }
            m.querySelector('.ac-pop').hidden = true;
            m.querySelector('[data-menu-btn]').setAttribute('aria-expanded', 'false');
        });
    }
    menus.forEach(function (m) {
        var btn = m.querySelector('[data-menu-btn]');
        var pop = m.querySelector('.ac-pop');
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            closeAll(m);
            pop.hidden = !pop.hidden;
            btn.setAttribute('aria-expanded', pop.hidden ? 'false' : 'true');
        });
    });
    document.addEventListener('click', function () { closeAll(null); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeAll(null); shell.classList.remove('is-open'); } });
})();
</script>
@include('public.partials.password-toggle', ['enhance' => true])
@stack('scripts')
</body>
</html>
