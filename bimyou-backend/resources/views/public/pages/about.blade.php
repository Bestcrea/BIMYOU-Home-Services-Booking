@extends('layouts.public')

@section('title', __('About'))
@section('meta_description', __('About BIMYON — the marketplace connecting homeowners with verified tradespeople across Morocco.'))

@section('content')
@php
    $values = [
        ['icon' => 'shield-check', 'title' => __('Trust'), 'text' => __('Every professional is identity-checked before accepting jobs.')],
        ['icon' => 'card', 'title' => __('Transparency'), 'text' => __('Clear prices, visible profiles and secure payments.')],
        ['icon' => 'star', 'title' => __('Quality'), 'text' => __('Real reviews from customers help the best professionals stand out.')],
    ];
    $stats = [
        ['n' => 4, 'label' => __('steps from search to review')],
        ['n' => 3, 'label' => __('languages: Arabic, French, English')],
        ['n' => 2, 'label' => __('mobile apps: clients and professionals')],
    ];
@endphp

@include('public.partials.page-hero', [
    'eyebrow' => __('Our story'),
    'pageTitle' => __('About BIMYON'),
    'pageSubtitle' => __('A marketplace built to make finding a reliable tradesperson simple.'),
    'heroVisual' => 'none',
])

<section class="pg-section" aria-labelledby="story-title">
    <div class="pg-wrap">
        <div class="pg-grid pg-grid--2" style="align-items: center; gap: 3rem">
            <div data-reveal="start">
                <div style="position: relative; aspect-ratio: 1389 / 1000; border-radius: 2rem; background: linear-gradient(160deg, #F2F5FC 0%, #DCE5FA 100%); overflow: hidden; box-shadow: 0 20px 50px rgba(20,40,100,.12)">
                    <picture>
                        <source srcset="{{ asset('images/team-bimyon.webp') }}" type="image/webp">
                        <img src="{{ asset('images/team-bimyon.png') }}" alt="{{ __('BIMYON team of building trades professionals') }}" width="1389" height="796" loading="lazy" decoding="async" style="position: absolute; bottom: 0; width: 100%; height: auto">
                    </picture>
                </div>
            </div>
            <div data-reveal="end">
                <h2 id="story-title" class="pg-h2" style="margin-top: 0">{{ __('Our story') }}</h2>
                <div style="margin-top: 1.25rem; display: grid; gap: 1rem; line-height: 1.75; color: #6B7690; font-size: 1.05rem">
                    <p>{{ __("BIMYON is a marketplace that connects homeowners with verified tradespeople. We believe finding a reliable plumber, electrician, or painter shouldn't be stressful.") }}</p>
                    <p>{{ __('Every professional on our platform goes through identity verification before they can accept jobs. Payments are processed securely, and both parties can resolve disputes through our support team.') }}</p>
                    <p>{{ __("We're currently operating across major cities in Morocco, with more regions coming soon.") }}</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pg-section pg-section--soft" aria-labelledby="values-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('What we stand for') }}</span>
            <h2 id="values-title" class="pg-h2">{{ __('Our values') }}</h2>
        </div>
        <div class="pg-grid pg-grid--3">
            @foreach ($values as $item)
                <div data-reveal style="--rd: {{ $loop->index * 110 }}ms">
                    <article class="pg-card">
                        <span class="pg-icon">@include('public.partials.icon', ['icon' => $item['icon'], 'iconSize' => 'h-6 w-6'])</span>
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['text'] }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="pg-section" aria-labelledby="glance-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <h2 id="glance-title" class="pg-h2">{{ __('BIMYON at a glance') }}</h2>
        </div>
        <div class="pg-stats">
            @foreach ($stats as $stat)
                <div class="pg-stat" data-reveal="zoom" style="--rd: {{ $loop->index * 120 }}ms">
                    <strong data-count="{{ $stat['n'] }}">{{ $stat['n'] }}</strong>
                    <span>{{ $stat['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="pg-section pg-section--soft" aria-labelledby="where-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('Where we operate') }}</span>
            <h2 id="where-title" class="pg-h2">{{ __('Across Morocco') }}</h2>
            <p class="pg-lead">{{ __("We're growing across Morocco. Verified pros are available in these cities and surrounding areas.") }}</p>
        </div>
        <ul class="pg-chips" style="list-style: none; margin: 0; padding: 0">
            @foreach ($cities as $city)
                <li data-reveal="zoom" style="--rd: {{ $loop->index * 70 }}ms"><span class="pg-chip" style="display: inline-flex; align-items: center; gap: .4rem">@include('public.partials.icon', ['icon' => 'map-pin', 'iconSize' => 'h-4 w-4']) {{ __($city) }}</span></li>
            @endforeach
        </ul>
    </div>
</section>

<section class="pg-section">
    <div class="pg-wrap" data-reveal>
        <div class="pg-cta">
            <div>
                <h2>{{ __("Questions? We'd love to hear from you.") }}</h2>
                <p>{{ __('Have a question or need help? Reach out to our team.') }}</p>
            </div>
            <div class="pg-cta-actions">
                <a href="{{ route('contact') }}" class="btn btn-lg btn-gold">{{ __('Contact us') }}</a>
                <a href="{{ route('register.client') }}" class="btn btn-lg btn-outline">{{ __('Get started free') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
