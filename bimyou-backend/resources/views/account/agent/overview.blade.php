@extends('layouts.account')

@section('title', __('Agent dashboard'))
@section('account_title', __('Agent dashboard'))

@section('account_content')
@php
    use App\Enums\PropertyInquiryStatus;
    use App\Enums\VerificationStatus;
    use App\Support\AccountUi as Ui;
    $verification = $profile?->verification_status;
    $l = $stats['listings'];
@endphp

<section class="ac-hero">
    <h2>{{ __('Welcome back, :name.', ['name' => $user->name]) }}</h2>
    <p>{{ __('Manage your listings, visit requests and reputation from one place.') }}</p>
    <div class="ac-tools">
        <a href="{{ route('provider.properties.create') }}" class="ac-btn ac-gold">{!! Ui::icon('plus') !!}{{ __('Add a property') }}</a>
        <a href="{{ route('provider.properties.index') }}" class="ac-btn ac-ghost">{!! Ui::icon('building') !!}{{ __('My properties') }}</a>
        <a href="{{ route('provider.properties.inquiries') }}" class="ac-btn ac-ghost">{!! Ui::icon('calendar') !!}{{ __('Requests and visits') }}</a>
        <a href="{{ route('dash.chat') }}" class="ac-btn ac-ghost">{!! Ui::icon('chat') !!}{{ __('Messages') }}</a>
    </div>
</section>

@if ($verification === VerificationStatus::Pending)
    <div class="ac-notice">{!! Ui::icon('shield') !!}<div><b>{{ __('Your profile is waiting for approval.') }}</b><div>{{ __('You appear on the website once the BIMYON team has verified your profile. Complete it below to speed things up.') }}</div></div></div>
@elseif ($verification === VerificationStatus::Rejected)
    <div class="ac-notice">{!! Ui::icon('alert') !!}<div><b>{{ __('Your profile was not approved.') }}</b><div>{{ __('Please review your details and contact support.') }} <a class="ac-more" href="{{ route('dash.support') }}">{{ __('Contact support') }}</a></div></div></div>
@endif

@include('account.partials.period-filter', ['range' => $range])

<div class="ac-grid ac-g4" style="margin-bottom: 1rem">
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Listings') }}<span class="ac-kpi-ic">{!! Ui::icon('building') !!}</span></div>
        <div class="ac-kpi-v">{{ $l['total'] }}</div>
        <div class="ac-kpi-foot">{{ __(':active online · :pending pending', ['active' => $l['active'], 'pending' => $l['pending']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Sold / rented') }}<span class="ac-kpi-ic">{!! Ui::icon('check') !!}</span></div>
        <div class="ac-kpi-v">{{ $l['sold'] }} / {{ $l['rented'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count archived', ['count' => $l['archived']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Contact requests') }}<span class="ac-kpi-ic">{!! Ui::icon('mail') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['contact_requests'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count interested client(s)', ['count' => $stats['interested_clients']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Favourites received') }}<span class="ac-kpi-ic">{!! Ui::icon('heart') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['favorites_received'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count views in total', ['count' => $stats['views_total']]) }}</div>
    </div>
</div>

<div class="ac-grid ac-g4" style="margin-bottom: 1rem">
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Visit requests') }}<span class="ac-kpi-ic">{!! Ui::icon('calendar') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['visits']['requested'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count waiting for your answer', ['count' => $stats['visits']['pending']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Visits accepted') }}<span class="ac-kpi-ic">{!! Ui::icon('check') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['visits']['accepted'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count declined', ['count' => $stats['visits']['declined']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Rating') }}<span class="ac-kpi-ic">{!! Ui::icon('star') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['rating_avg'] > 0 ? number_format($stats['rating_avg'], 1) : '—' }}</div>
        <div class="ac-kpi-foot">{{ __(':count review(s)', ['count' => $stats['reviews_count']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Pending review') }}<span class="ac-kpi-ic">{!! Ui::icon('clock') !!}</span></div>
        <div class="ac-kpi-v">{{ $l['pending'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count rejected', ['count' => $l['rejected']]) }}</div>
    </div>
</div>

<div class="ac-grid ac-g21" style="margin-bottom: 1rem">
    @include('account.partials.series-chart', ['series' => $stats['series']['requests'], 'title' => __('Contact and visit requests')])

    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Latest requests') }}</h2><a class="ac-more" href="{{ route('provider.properties.inquiries') }}">{{ __('See all') }}</a></div>
        @forelse ($recentInquiries as $inquiry)
            <div class="ac-n-row">
                <div class="ac-grow">
                    <div class="ac-n-title">{{ $inquiry->name }} <span class="ac-pill ac-p-info">{{ __($inquiry->type->label()) }}</span>@if ($inquiry->status === PropertyInquiryStatus::New) <span class="ac-pill ac-p-bad">{{ __('New') }}</span>@endif</div>
                    <div class="ac-muted">{{ $inquiry->property?->title }}</div>
                </div>
            </div>
        @empty
            <div class="ac-empty">{{ __('No inquiries yet. They will appear here as soon as a visitor writes to you.') }}</div>
        @endforelse
    </div>
</div>
@endsection
