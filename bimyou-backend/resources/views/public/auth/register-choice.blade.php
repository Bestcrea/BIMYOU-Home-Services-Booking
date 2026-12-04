@extends('layouts.guest', ['title' => __('Register')])

@section('guest_content')
<style>
    .choice-card { display: flex; gap: 1rem; align-items: center; padding: .85rem 1rem; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; text-decoration: none; color: inherit; transition: border-color .15s, box-shadow .15s; }
    .choice-card:hover, .choice-card:focus-visible { border-color: #021F94; box-shadow: 0 4px 16px rgba(2, 31, 148, .12); outline: none; }
    .choice-card + .choice-card { margin-top: .9rem; }
    .choice-icon { flex: none; display: grid; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: 9999px; background: #eef1fb; color: #021F94; }
    .choice-title { display: block; font-size: .95rem; font-weight: 700; color: #111827; }
    .choice-text { display: block; margin-top: .1rem; font-size: .78rem; color: #6b7280; line-height: 1.4; }
    .choice-arrow { margin-inline-start: auto; color: #021F94; flex: none; }
    [dir="rtl"] .choice-arrow { transform: scaleX(-1); }
</style>

<h1 class="mb-1 text-xl font-bold leading-snug text-bimyon-ink">{{ __('Join BIMYON') }}</h1>
<p class="mb-6 text-sm text-bimyon-muted">{{ __('Choose the type of account you want to create') }}</p>

<a href="{{ route('register.client') }}" class="choice-card">
    <span class="choice-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    </span>
    <span>
        <span class="choice-title">{{ __('I am a client') }}</span>
        <span class="choice-text">{{ __('Find and book trusted tradespeople for your home') }}</span>
    </span>
    <svg class="choice-arrow" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
</a>

<a href="{{ route('register.tradesperson') }}" class="choice-card">
    <span class="choice-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
    </span>
    <span>
        <span class="choice-title">{{ __('I am a professional') }}</span>
        <span class="choice-text">{{ __('Offer your services and win new clients') }}</span>
    </span>
    <svg class="choice-arrow" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
</a>

<a href="{{ route('register.agent') }}" class="choice-card">
    <span class="choice-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
    </span>
    <span>
        <span class="choice-title">{{ __('I am a real estate agent') }}</span>
        <span class="choice-text">{{ __('Publish apartments, houses and land and receive visit requests') }}</span>
    </span>
    <svg class="choice-arrow" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
</a>

<p class="mt-6 text-center text-sm text-bimyon-muted">
    {{ __('Already registered?') }} <a href="{{ route('login') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Sign in') }}</a>
</p>
@endsection
