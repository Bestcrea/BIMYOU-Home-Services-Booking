@extends('layouts.account')

@section('title', __('Your dashboard'))
@section('account_title', __('Your dashboard'))

@section('account_content')
@php
    use App\Support\AccountUi as Ui;
    $max = max(1, collect($months)->max('value'));
@endphp

<section class="ac-hero">
    <h2>{{ __('Welcome back, :name.', ['name' => $user->name]) }}</h2>
    <p>{{ __('Find a professional, follow your bookings and keep your favourite artisans close at hand.') }}</p>
    <div class="ac-tools">
        <a href="{{ route('dash.services') }}" class="ac-btn ac-gold">{!! Ui::icon('search') !!}{{ __('Find a service') }}</a>
        <a href="{{ route('dash.bookings') }}" class="ac-btn ac-ghost">{!! Ui::icon('calendar') !!}{{ __('My bookings') }}</a>
        <a href="{{ route('account') }}" class="ac-btn ac-ghost">{!! Ui::icon('user') !!}{{ __('Account settings') }}</a>
    </div>
</section>

<div class="ac-grid ac-g4" style="margin-bottom: 1rem">
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Bookings') }}<span class="ac-kpi-ic">{!! Ui::icon('calendar') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['total'] }}</div>
        <div class="ac-kpi-foot">{{ __(':count completed', ['count' => $stats['completed']]) }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Active jobs') }}<span class="ac-kpi-ic">{!! Ui::icon('clock') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['active'] }}</div>
        <div class="ac-kpi-foot">{{ __('Pending, accepted or in progress') }}</div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Favourite professionals') }}<span class="ac-kpi-ic">{!! Ui::icon('heart') !!}</span></div>
        <div class="ac-kpi-v">{{ $stats['favorites'] }}</div>
        <div class="ac-kpi-foot"><a class="ac-more" href="{{ route('dash.favorites') }}">{{ __('See all') }}</a></div>
    </div>
    <div class="ac-card ac-kpi">
        <div class="ac-kpi-top">{{ __('Total spent') }}<span class="ac-kpi-ic">{!! Ui::icon('wallet') !!}</span></div>
        <div class="ac-kpi-v" dir="ltr" style="text-align: start">{{ Ui::money($stats['spent']) }}</div>
        <div class="ac-kpi-foot">{{ __('Confirmed payments') }}</div>
    </div>
</div>

@if ($stats['unreviewed'] > 0)
    <div class="ac-notice">
        {!! Ui::icon('star') !!}
        <div>
            <b>{{ __('You have :count completed job(s) waiting for your review.', ['count' => $stats['unreviewed']]) }}</b>
            <div><a class="ac-more" href="{{ route('dash.reviews') }}">{{ __('Leave a review') }}</a></div>
        </div>
    </div>
@endif

<div class="ac-grid ac-g21" style="margin-bottom: 1rem">
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Active jobs') }}</h2><a class="ac-more" href="{{ route('dash.bookings') }}">{{ __('See all') }}</a></div>
        @if ($activeBookings->isEmpty())
            <div class="ac-empty">{!! Ui::icon('calendar') !!}{{ __('No active job right now.') }}<br>
                <a class="ac-more" href="{{ route('dash.services') }}">{{ __('Browse services') }}</a></div>
        @else
            <ul class="ac-list">
                @foreach ($activeBookings->take(5) as $b)
                    @php [$label, $cls] = Ui::bookingStatus($b->status); @endphp
                    <li>
                        <span class="ac-tile-ic">{!! Ui::icon('wrench') !!}</span>
                        <div class="ac-grow"><b>{{ $b->category?->name }}</b><span>{{ $b->tradesperson?->name ?? __('Awaiting match') }} · {{ $b->created_at?->format('Y-m-d') }}</span></div>
                        <span class="ac-pill {{ $cls }}">{{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Bookings per month') }}</h2></div>
        <div class="ac-bars" role="img" aria-label="{{ __('Bookings per month') }}">
            @foreach ($months as $m)
                <div class="ac-bar" title="{{ $m['value'] }}"><span>{{ $m['value'] }}</span><i style="height: {{ max(3, (int) round($m['value'] / $max * 100)) }}%"></i><span>{{ $m['label'] }}</span></div>
            @endforeach
        </div>
    </div>
</div>

<div class="ac-grid ac-g2" style="margin-bottom: 1rem">
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Services') }}</h2><a class="ac-more" href="{{ route('dash.services') }}">{{ __('See all') }}</a></div>
        <div class="ac-grid ac-g2" style="gap: .7rem">
            @foreach ($categories as $c)
                <a class="ac-tile" href="{{ $c->publicUrl() }}"><span class="ac-tile-ic">{!! Ui::icon('wrench') !!}</span><div><b>{{ __($c->name) }}</b></div></a>
            @endforeach
        </div>
    </div>
    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Favourite professionals') }}</h2><a class="ac-more" href="{{ route('dash.favorites') }}">{{ __('See all') }}</a></div>
        @forelse ($favorites as $pro)
            <div class="ac-pro" style="padding: .5rem 0">
                <span class="ac-avatar">@if ($pro->avatar_path)<img src="{{ \App\Support\Uploads::url($pro->avatar_path) }}" alt="">@else{{ \App\Support\PublicSite::initial($pro->name) }}@endif</span>
                <div><b>{{ $pro->name }}</b><span>{{ $pro->tradespersonProfile?->city }}</span></div>
            </div>
        @empty
            <div class="ac-empty">{!! Ui::icon('heart') !!}{{ __('You have not saved any professional yet.') }}</div>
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
