@extends('layouts.account')

@section('title', $tab === 'requests' ? __('Mission requests') : __('My missions'))
@section('account_title', $tab === 'requests' ? __('Mission requests') : __('My missions'))

@section('account_content')
@php use App\Enums\BookingStatus; use App\Support\AccountUi as Ui; @endphp
<div class="ac-toolbar" style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;justify-content:space-between;margin-bottom:1rem">
<div class="ac-chips" style="margin:0">
    <a href="{{ route('dash.jobs') }}" class="ac-chip {{ $tab === 'mine' ? 'is-on' : '' }}">{{ __('My missions') }}</a>
    <a href="{{ route('dash.requests') }}" class="ac-chip {{ $tab === 'requests' ? 'is-on' : '' }}">{{ __('Mission requests') }}@if ($requests->count()) ({{ $requests->count() }})@endif</a>
</div>
<a href="{{ route('dash.my-services') }}#service-form" class="ac-btn ac-primary">{!! Ui::icon('plus') !!}{{ __('Add a mission') }}</a>
</div>

@if ($tab === 'requests')
    @if ($requests->isEmpty())
        <div class="ac-card"><div class="ac-empty">{!! Ui::icon('briefcase') !!}{{ __('No open request right now.') }}<br>{{ __('Requests appear here when a client needs one of the services you offer.') }}</div></div>
    @else
        <div class="ac-grid ac-g2">
            @foreach ($requests as $b)
                <div class="ac-card">
                    <div class="ac-card-top"><h2>{{ $b->category?->name ? __($b->category->name) : '' }}</h2><span class="ac-pill ac-p-warn">{{ __('Pending') }}</span></div>
                    <p style="margin: 0 0 .5rem">{{ $b->description }}</p>
                    <p class="ac-muted" style="margin: 0">{!! Ui::icon('pin') !!}{{ $b->address }}</p>
                    <p class="ac-muted">{{ __('Client: :name', ['name' => \App\Support\PublicSite::shortName($b->client?->name)]) }} · {{ $b->created_at?->diffForHumans() }}</p>
                    <form method="POST" action="{{ route('dash.jobs.status', $b) }}">
                        @csrf
                        <input type="hidden" name="status" value="accepted">
                        <button type="submit" class="ac-btn ac-primary ac-sm">{!! Ui::icon('check') !!}{{ __('Accept this job') }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
@else
    <div class="ac-chips" style="margin-bottom: 1rem">
        <a href="{{ route('dash.jobs') }}" class="ac-chip {{ $status === '' ? 'is-on' : '' }}">{{ __('All') }}</a>
        @foreach ($statuses as $s)
            <a href="{{ route('dash.jobs', ['status' => $s->value]) }}" class="ac-chip {{ $status === $s->value ? 'is-on' : '' }}">{{ Ui::bookingStatus($s)[0] }}</a>
        @endforeach
    </div>
    @if ($jobs->isEmpty())
        <div class="ac-card"><div class="ac-empty">{!! Ui::icon('briefcase') !!}{{ __('No jobs here yet.') }}</div></div>
    @else
        <div class="ac-tablewrap">
            <table class="ac-table">
                <thead><tr><th>{{ __('Service') }}</th><th>{{ __('Client') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th><th>{{ __('Amount') }}</th><th class="ac-end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @foreach ($jobs as $b)
                    @php [$label, $cls] = Ui::bookingStatus($b->status); @endphp
                    <tr>
                        <td><b>{{ $b->category?->name ? __($b->category->name) : '—' }}</b><div class="ac-muted">{{ \Illuminate\Support\Str::limit((string) $b->description, 60) }}</div></td>
                        <td>{{ \App\Support\PublicSite::shortName($b->client?->name) }}</td>
                        <td><span class="ac-pill {{ $cls }}">{{ $label }}</span></td>
                        <td class="ac-nowrap" dir="ltr"><span style="display:block;text-align:start">{{ $b->created_at?->format('Y-m-d') }}</span></td>
                        <td class="ac-nowrap" dir="ltr"><span style="display:block;text-align:start">{{ $b->payment ? Ui::money((int) $b->payment->payout_amount) : '—' }}</span></td>
                        <td class="ac-end">
                            @php
                                $next = match ($b->status) {
                                    BookingStatus::Accepted => ['in_progress', __('Start the job'), 'clock'],
                                    BookingStatus::InProgress => ['completed', __('Mark as completed'), 'check'],
                                    default => null,
                                };
                            @endphp
                            <span class="ac-icons">
                                @if ($next)
                                    <form method="POST" action="{{ route('dash.jobs.status', $b) }}" class="ac-inline">@csrf<input type="hidden" name="status" value="{{ $next[0] }}"><button type="submit" class="ac-ic" title="{{ $next[1] }}" aria-label="{{ $next[1] }}">{!! Ui::icon($next[2]) !!}</button></form>
                                @endif
                                @if (in_array($b->status, [BookingStatus::Accepted], true))
                                    <form method="POST" action="{{ route('dash.jobs.status', $b) }}" class="ac-inline" onsubmit="return confirm(@js(__('Cancel this booking?')))">@csrf<input type="hidden" name="status" value="cancelled"><button type="submit" class="ac-ic ac-ic-danger" title="{{ __('Cancel') }}" aria-label="{{ __('Cancel') }}">{!! Ui::icon('trash') !!}</button></form>
                                @endif
                            </span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $jobs->links('account.partials.pager') }}
    @endif
@endif
@endsection
