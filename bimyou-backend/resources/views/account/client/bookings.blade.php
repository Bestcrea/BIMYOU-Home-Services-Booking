@extends('layouts.account')

@section('title', __('My bookings'))
@section('account_title', __('My bookings'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<div class="ac-chips" style="margin-bottom: 1rem">
    <a href="{{ route('dash.bookings') }}" class="ac-chip {{ $status === '' ? 'is-on' : '' }}">{{ __('All') }}</a>
    @foreach ($statuses as $s)
        <a href="{{ route('dash.bookings', ['status' => $s->value]) }}" class="ac-chip {{ $status === $s->value ? 'is-on' : '' }}">{{ Ui::bookingStatus($s)[0] }}</a>
    @endforeach
</div>

@if ($bookings->isEmpty())
    <div class="ac-card"><div class="ac-empty">{!! Ui::icon('calendar') !!}{{ __('No bookings here yet.') }}<br><a class="ac-more" href="{{ route('dash.services') }}">{{ __('Browse services') }}</a></div></div>
@else
    <div class="ac-tablewrap">
        <table class="ac-table">
            <thead><tr>
                <th>{{ __('Service') }}</th><th>{{ __('Tradesperson') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th><th>{{ __('Amount') }}</th><th class="ac-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @foreach ($bookings as $b)
                @php [$label, $cls] = Ui::bookingStatus($b->status); @endphp
                <tr>
                    <td><b>{{ $b->category?->name ? __($b->category->name) : '—' }}</b><div class="ac-muted">{{ \Illuminate\Support\Str::limit((string) $b->description, 60) }}</div></td>
                    <td>@if ($b->tradesperson){{ $b->tradesperson->name }}@else<span class="ac-muted">{{ __('Awaiting match') }}</span>@endif</td>
                    <td><span class="ac-pill {{ $cls }}">{{ $label }}</span></td>
                    <td class="ac-nowrap" dir="ltr"><span style="display:block;text-align:start">{{ $b->created_at?->format('Y-m-d') }}</span></td>
                    <td class="ac-nowrap" dir="ltr"><span style="display:block;text-align:start">{{ $b->payment ? Ui::money((int) $b->payment->amount) : '—' }}</span></td>
                    <td class="ac-end">
                        <span class="ac-icons">
                            @if ($b->status === \App\Enums\BookingStatus::Completed && $b->tradesperson_id && ! $b->review)
                                <a href="{{ route('dash.reviews') }}" class="ac-ic" title="{{ __('Leave a review') }}" aria-label="{{ __('Leave a review') }}">{!! Ui::icon('star') !!}</a>
                            @endif
                            @if (in_array($b->status, [\App\Enums\BookingStatus::Pending, \App\Enums\BookingStatus::Accepted], true))
                                <form method="POST" action="{{ route('dash.bookings.cancel', $b) }}" class="ac-inline" onsubmit="return confirm(@js(__('Cancel this booking?')))">
                                    @csrf
                                    <button type="submit" class="ac-ic ac-ic-danger" title="{{ __('Cancel') }}" aria-label="{{ __('Cancel') }}">{!! Ui::icon('trash') !!}</button>
                                </form>
                            @endif
                        </span>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $bookings->links('account.partials.pager') }}
@endif
@endsection
