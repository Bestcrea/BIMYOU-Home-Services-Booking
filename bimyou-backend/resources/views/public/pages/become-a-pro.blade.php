@extends('layouts.public')

@section('title', __('Become a pro'))
@section('meta_description', __('Join BIMYON as a tradesperson. Reach new clients, manage bookings, and get paid securely.'))

@section('content')
@php
    $benefits = [
        ['icon' => 'map-pin', 'text' => __('Get matched with clients in your area and trade category')],
        ['icon' => 'lock', 'text' => __('Secure payments — no chasing invoices')],
        ['icon' => 'star', 'text' => __('Build your reputation with verified reviews')],
        ['icon' => 'grid', 'text' => __('Simple dashboard to manage jobs and earnings')],
        ['icon' => 'chat', 'text' => __('Chat with your clients directly in the app')],
        ['icon' => 'clock', 'text' => __('Get notified in the app whenever a booking changes')],
    ];
    $joinSteps = [
        ['title' => __('Create your account'), 'text' => __('Register as a professional with your email or phone number.')],
        ['title' => __('Get verified'), 'text' => __('Submit your identity documents. The BIMYON team reviews them.')],
        ['title' => __('Start receiving requests'), 'text' => __('Once approved, your profile is visible and clients can book you.')],
    ];
    $faqs = [
        ['q' => __('Is it free to join?'), 'a' => __('Yes, applying is free.')],
        ['q' => __('How does verification work?'), 'a' => __('Professionals submit identity documents that the BIMYON team reviews. Only professionals whose profile has been approved appear on this website and can be chosen for a booking.')],
        ['q' => __('How do I get paid?'), 'a' => __('Once you mark a job as completed, the client pays securely in the app.')],
    ];
@endphp

@include('public.partials.page-hero', [
    'eyebrow' => __('For tradespeople'),
    'crumb' => __('Become a pro'),
    'pageTitle' => __('Grow your business with BIMYON'),
    'pageSubtitle' => __('Join BIMYON and reach new clients in your area.'),
    'heroVisual' => 'team',
    'ctaPrimary' => [__("Apply now — it's free"), route('register.tradesperson')],
    'ctaSecondary' => [__('See how it works'), route('how-it-works')],
])

<section class="pg-section" aria-labelledby="why-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <h2 id="why-title" class="pg-h2">{{ __('Why join?') }}</h2>
        </div>
        <div class="pg-grid pg-grid--3">
            @foreach ($benefits as $benefit)
                <div data-reveal style="--rd: {{ ($loop->index % 3) * 110 }}ms">
                    <article class="pg-card">
                        <span class="pg-icon">@include('public.partials.icon', ['icon' => $benefit['icon'], 'iconSize' => 'h-6 w-6'])</span>
                        <p style="margin-top: 1rem; font-weight: 700; color: #0E1B3D; font-size: 1.05rem">{{ $benefit['text'] }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="pg-section pg-section--soft" aria-labelledby="join-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('In three steps') }}</span>
            <h2 id="join-title" class="pg-h2">{{ __('How to join us') }}</h2>
        </div>
        <div class="stp" data-stepper style="--n: {{ count($joinSteps) }}">
            <div class="stp-track" aria-hidden="true"><span class="stp-fill"></span></div>
            <ol class="stp-list">
                @foreach ($joinSteps as $step)
                    <li class="stp-item">
                        <span class="stp-badge">{{ $loop->iteration }}</span>
                        <div>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

<section class="pg-section" aria-labelledby="pro-faq-title">
    <div class="pg-wrap" style="max-width: 48rem">
        <div class="pg-head" data-reveal>
            <h2 id="pro-faq-title" class="pg-h2">{{ __('Questions from professionals') }}</h2>
        </div>
        <div data-reveal>
            @foreach ($faqs as $faq)
                <details class="faq-item">
                    <summary>
                        <span>{{ $faq['q'] }}</span>
                        @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-5 w-5'])
                    </summary>
                    <p class="faq-body">{{ $faq['a'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

<section class="pg-section" style="padding-top: 0">
    <div class="pg-wrap" data-reveal>
        <div class="pg-cta">
            <div>
                <h2>{{ __('Ready to grow your business?') }}</h2>
                <p>{{ __('Join BIMYON and reach new clients in your area.') }}</p>
            </div>
            <div class="pg-cta-actions">
                <a href="{{ route('register.tradesperson') }}" class="btn btn-lg btn-gold">{{ __("Apply now — it's free") }}</a>
                <a href="{{ route('faq') }}" class="btn btn-lg btn-outline">{{ __('Read the FAQ') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
