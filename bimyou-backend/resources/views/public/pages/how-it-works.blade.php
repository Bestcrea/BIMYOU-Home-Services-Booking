@extends('layouts.public')

@section('title', __('How it works'))
@section('meta_description', __('Learn how BIMYON works — find a pro, book a job, pay securely, and leave a review.'))

@section('content')
@php
    $steps = [
        ['title' => __('Find a verified pro'), 'text' => __('Browse by category and location. Every tradesperson is identity-checked before they can accept jobs.')],
        ['title' => __('Book and message'), 'text' => __('Describe your job, pick a time, and chat with your pro directly through the app.')],
        ['title' => __('Pay securely'), 'text' => __('Once the professional marks the job as completed, you pay securely in the app.')],
        ['title' => __('Leave a review'), 'text' => __('Rate your experience to help other homeowners find great tradespeople.')],
    ];
    $guarantees = [
        ['icon' => 'shield-check', 'title' => __('Verified professionals'), 'text' => __("A professional's identity is verified before they accept jobs.")],
        ['icon' => 'lock', 'title' => __('Secure payments'), 'text' => __('You pay through the app once the job is completed.')],
        ['icon' => 'star', 'title' => __('Trusted reviews'), 'text' => __('Our professionals are rated by our customers.')],
        ['icon' => 'chat', 'title' => __('Booking and changes'), 'text' => __('Manage your bookings directly in the app.')],
    ];
    $stages = [
        ['label' => __('Pending'), 'text' => __('You send your request.')],
        ['label' => __('Accepted'), 'text' => __('The professional accepts it.')],
        ['label' => __('In progress'), 'text' => __('The work starts.')],
        ['label' => __('Completed'), 'text' => __('The job is done, you pay and review.')],
    ];
@endphp

@include('public.partials.page-hero', [
    'eyebrow' => __('Simple and transparent'),
    'pageTitle' => __('How it works'),
    'pageSubtitle' => __('From search to review, in four simple steps.'),
    'heroVisual' => 'cycle',
    'ctaPrimary' => [__('Browse services'), route('services.index')],
    'ctaSecondary' => [__('Read the FAQ'), route('faq')],
])

<section class="pg-section" aria-labelledby="steps-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <h2 id="steps-title" class="pg-h2">{{ __('Four simple steps, from your search to your review.') }}</h2>
        </div>
        <ol class="tl" data-timeline>
            <span class="tl-line" aria-hidden="true"><span class="tl-fill"></span></span>
            @foreach ($steps as $step)
                <li class="tl-item">
                    <span class="tl-dot" data-reveal="zoom">{{ $loop->iteration }}</span>
                    <div class="tl-copy" data-reveal="{{ $loop->odd ? 'start' : 'end' }}">
                        <p class="tl-step">{{ __('Step :number', ['number' => $loop->iteration]) }}</p>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['text'] }}</p>
                    </div>
                    <div class="tl-art" data-reveal="{{ $loop->odd ? 'end' : 'start' }}">
                        @include('public.partials.how-it-works-art', ['n' => $loop->iteration, 'label' => $step['title']])
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="pg-section pg-section--soft" aria-labelledby="guarantees-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('Our guarantees') }}</span>
            <h2 id="guarantees-title" class="pg-h2">{{ __('Built so you can book with peace of mind.') }}</h2>
        </div>
        <div class="pg-grid pg-grid--4">
            @foreach ($guarantees as $item)
                <div data-reveal style="--rd: {{ $loop->index * 100 }}ms">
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

<section class="pg-section" aria-labelledby="stages-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <h2 id="stages-title" class="pg-h2">{{ __('Follow your booking') }}</h2>
            <p class="pg-lead">{{ __('Every booking moves through clear stages, and you are notified in the app at each change.') }}</p>
        </div>
        <div class="stp" data-stepper style="--n: {{ count($stages) }}">
            <div class="stp-track" aria-hidden="true"><span class="stp-fill"></span></div>
            <ol class="stp-list">
                @foreach ($stages as $stage)
                    <li class="stp-item">
                        <span class="stp-badge">{{ $loop->iteration }}</span>
                        <div>
                            <h3>{{ $stage['label'] }}</h3>
                            <p>{{ $stage['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

<section class="pg-section" style="padding-top: 0">
    <div class="pg-wrap" data-reveal>
        <div class="pg-cta">
            <div>
                <h2>{{ __('Ready to get started?') }}</h2>
                <p>{{ __('Find a verified professional in your city today.') }}</p>
            </div>
            <div class="pg-cta-actions">
                <a href="{{ route('services.index') }}" class="btn btn-lg btn-gold">{{ __('Browse services') }}</a>
                <a href="{{ route('register.client') }}" class="btn btn-lg btn-outline">{{ __('Get started free') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
