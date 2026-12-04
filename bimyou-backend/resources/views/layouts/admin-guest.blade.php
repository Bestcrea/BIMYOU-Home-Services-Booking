<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Admin Login') }} — BIMYON</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased bg-white-convolvulus min-h-screen flex items-center justify-center">
    <div class="w-full max-w-md px-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8">
            <div class="mb-4 flex justify-center"><img src="{{ asset('images/logo_mark.png') }}" alt="BIMYON" width="78" height="70" class="h-[70px] w-auto"></div>
            <h1 class="text-2xl font-bold text-imperial-blue mb-1 text-center">BIMYON Admin</h1>
            <p class="text-sm text-gray-500 mb-6 text-center">{{ __('Sign in with your staff account') }}</p>
            {{ $slot }}
        </div>
        <p class="mt-4 flex justify-center gap-4 text-sm text-gray-500">
            @foreach (['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'] as $code => $name)
                <a href="{{ route('admin.language', $code) }}" lang="{{ $code }}" class="{{ app()->getLocale() === $code ? 'font-bold text-imperial-blue' : 'hover:text-imperial-blue' }}">{{ $name }}</a>
            @endforeach
        </p>
    </div>
    @livewireScripts
@include('public.partials.password-toggle')
</body>
</html>
