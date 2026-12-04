@extends('layouts.account')

@section('title', __('Pro dashboard'))
@section('account_title', __('Pro dashboard'))

@section('account_content')
@php
    use App\Enums\VerificationStatus;
    use App\Support\AccountUi as Ui;
    $max = max(1, collect($months)->max('value'));
    $done = collect($steps)->where('done', true)->count();
    $pct = (int) round($done / max(1, count($steps)) * 100);
    $verification = $profile?->verification_status;
@endphp

<section class="ac-hero">
    <h2>{{ __('Welcome back, :name.', ['name' => $user->name]) }}</h2>
    <p>{{ __('Manage your jobs, your prices, your photos and your reputation from one place.') }}</p>
    <div class="ac-tools">
        <a href="{{ route('dash.requests') }}" class="ac-btn ac-gold">{!! Ui::icon('briefcase') !!}{{ __('Mission requests') }}@if ($stats['requests'] > 0) ({{ $stats['requests'] }})@endif</a>
        <a href="{{ route('dash.my-services') }}" class="ac-btn ac-ghost">{!! Ui::icon('tag') !!}{{ __('Missions I offer') }}</a>
        <a href="{{ route('provider.properties.index') }}" class="ac-btn ac-ghost">{!! Ui::icon('building') !!}{{ __('My properties') }}@if ($newPropertyInquiries > 0) ({{ $newPropertyInquiries }})@endif</a>
        <a href="{{ route('dash.my-services') }}#service-form" class="ac-btn ac-ghost">{!! Ui::icon('plus') !!}{{ __('Add a mission') }}</a>
        <a href="{{ route('provider.properties.create') }}" class="ac-btn ac-ghost">{!! Ui::icon('plus') !!}{{ __('Add a property') }}</a>
    </div>
</section>

@if ($verification === VerificationStatus::Pending)
    <div class="ac-notice">{!! Ui::icon('shield') !!}<div><b>{{ __('Your profile is waiting for approval.') }}</b><div>{{ __('You appear on the website once the BIMYON team has verified your profile. Complete it below to speed things up.') }}</div></div></div>
@elseif ($verification === VerificationStatus::Rejected)
    <div class="ac-notice">{!! Ui::icon('alert') !!}<div><b>{{ __('Your profile was not approved.') }}</b><div>{{ __('Please review your details and contact support.') }} <a class="ac-more" href="{{ route('dash.support') }}">{{ __('Contact support') }}</a></div></div></div>
@endif

@include('account.partials.period-filter', ['range' => $range])

<div class="ac-grid ac-g4" style="margin-bottom: 1rem">
    @foreach ([['total', __('Total revenue')], ['today', __('Today')], ['month', __('This month')], ['year', __('This year')]] as [$k, $lbl])
        <div class="ac-card ac-kpi">
            <div class="ac-kpi-top">{{ $lbl }}<span class="ac-kpi-ic">{!! Ui::icon('wallet') !!}</span></div>
            <div class="ac-kpi-v" dir="ltr" style="text-align: start">{{ Ui::money($periodStats['revenue'][$k]) }}</div>
            <div class="ac-kpi-foot">{{ __('Your price, without the platform commission') }}</div>
        </div>
    @endforeach
</div>

<div class="ac-grid ac-g4" style="margin-bottom: 1rem">
    @foreach ([['total', __('Bookings')], ['pending', __('Pending')], ['confirmed', __('Confirmed')], ['completed', __('Completed')]] as [$k, $lbl])
        <div class="ac-card ac-kpi">
            <div class="ac-kpi-top">{{ $lbl }}<span class="ac-kpi-ic">{!! Ui::icon('briefcase') !!}</span></div>
            <div class="ac-kpi-v">{{ $periodStats['bookings'][$k] }}</div>
            <div class="ac-kpi-foot">{{ $k === 'total' ? __(':count cancelled', ['count' => $periodStats['bookings']['cancelled']]) : __('For the chosen period') }}</div>
        </div>
    @endforeach
</div>

<div class="ac-grid ac-g2" style="margin-bottom: 1rem">
    @include('account.partials.series-chart', ['series' => $periodStats['series']['revenue'], 'title' => __('Revenue'), 'money' => true])
    @include('account.partials.series-chart', ['series' => $periodStats['series']['bookings'], 'title' => __('Bookings')])
</div>

<div class="ac-grid ac-g4" style="margin-bottom: 1rem">
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Total earnings') }}<span class="ac-kpi-ic">{!! Ui::icon('wallet') !!}</span></div>
        <div class="ac-kpi-v" dir="ltr" style="text-align: start">{{ Ui::money($earnings) }}</div>
        <div class="ac-kpi-foot">{{ __('Confirmed payouts') }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Active jobs') }}<span class="ac-kpi-ic">{!! Ui::icon('clock') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['active'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count completed', ['count' => $stats['completed']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Open requests') }}<span class="ac-kpi-ic">{!! Ui::icon('briefcase') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['requests'] }}</div>
        <div class="ac-kpi-foot"><a class="ac-more" href="{{ route('dash.requests') }}">{{ __('See requests') }}</a></div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Rating') }}<span class="ac-kpi-ic">{!! Ui::icon('star') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['rating'] > 0 ? number_format($stats['rating'], 1) : '—' }}</div>
        <div class="ac-kpi-foot">{{ __(':count review(s)', ['count' => $stats['reviews']]) }}</div>
    </div>
</div>

<div class="ac-grid ac-g21" style="margin-bottom: 1rem">
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Complete your space') }}</h2><span class="ac-pill {{ $pct === 100 ? 'ac-p-ok' : 'ac-p-warn' }}">{{ $pct }}%</span></div>
        <div class="ac-meter" aria-hidden="true"><i style="width: {{ $pct }}%"></i></div>
        <ul class="ac-list" style="margin-top: .8rem">
            @foreach ($steps as $step)
                <li>
                    <span class="ac-tile-ic" style="width: 2rem; height: 2rem; {{ $step['done'] ? '' : 'opacity:.45' }}">{!! Ui::icon($step['done'] ? 'check' : 'clock') !!}</span>
                    <div class="ac-grow"><b style="{{ $step['done'] ? 'text-decoration: line-through; opacity: .65' : '' }}">{{ $step['label'] }}</b></div>
                    @unless ($step['done'])<a class="ac-more" href="{{ route($step['route']) }}">{{ __('Do it') }}</a>@endunless
                </li>
            @endforeach
        </ul>
    </div>
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Jobs per month') }}</h2></div>
        <div class="ac-bars" role="img" aria-label="{{ __('Jobs per month') }}">
            @foreach ($months as $m)
                <div class="ac-bar" title="{{ $m['value'] }}"><span>{{ $m['value'] }}</span><i style="height: {{ max(3, (int) round($m['value'] / $max * 100)) }}%"></i><span>{{ $m['label'] }}</span></div>
            @endforeach
        </div>
    </div>
</div>

<div class="ac-grid ac-g2" style="margin-bottom: 1rem">
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Mission requests') }}</h2><a class="ac-more" href="{{ route('dash.requests') }}">{{ __('See all') }}</a></div>
        @forelse ($pendingRequests->take(4) as $b)
            <div class="ac-n-row">
                <div class="ac-grow"><div class="ac-n-title">{{ $b->category?->name ? __($b->category->name) : '' }}</div><div class="ac-muted">{{ \Illuminate\Support\Str::limit((string) $b->description, 90) }}</div><div class="ac-muted">{{ $b->address }}</div></div>
            </div>
        @empty
            <div class="ac-empty">{!! Ui::icon('briefcase') !!}{{ __('No open request right now.') }}</div>
        @endforelse
    </div>
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Missions I offer') }}</h2><a class="ac-more" href="{{ route('dash.my-services') }}">{{ __('Manage') }}</a></div>
        @forelse ($services->take(5) as $s)
            <div class="ac-n-row">
                <div class="ac-grow"><div class="ac-n-title">{{ $s->category?->name ? __($s->category->name) : '' }}</div><div class="ac-muted">{{ \App\Support\PublicSite::priceLabel($s->price_type, (int) $s->base_price) }}</div></div>
                <span class="ac-pill {{ $s->is_active ? 'ac-p-ok' : 'ac-p-mute' }}">{{ $s->is_active ? __('Visible') : __('Hidden') }}</span>
            </div>
        @empty
            <div class="ac-empty">{!! Ui::icon('tag') !!}{{ __('You have not added a service yet.') }}<br><a class="ac-more" href="{{ route('dash.my-services') }}">{{ __('Add a service') }}</a></div>
        @endforelse
    </div>
</div>

<div class="ac-card">
    <div class="ac-card-top"><h2>{{ __('Latest notifications') }}</h2><a class="ac-more" href="{{ route('dash.notifications') }}">{{ __('See all notifications') }}</a></div>
    @forelse ($notifications as $n)
        @php $d = Ui::describe($n); @endphp
        <div class="ac-n-row {{ $n->read_at ? '' : 'is-new' }}">
            <div class="ac-grow"><div class="ac-n-title">{{ $d['title'] }}</div>@if ($d['body'] !== '')<div class="ac-muted">{{ $d['body'] }}</div>@endif</div>
            <span class="ac-muted ac-nowrap">{{ $n->created_at?->diffForHumans() }}</span>
        </div>
    @empty
        <div class="ac-empty">{!! Ui::icon('bell') !!}{{ __('No notifications yet.') }}</div>
    @endforelse
</div>
@endsection
