@extends('layouts.account')

@section('title', __('Notifications'))
@section('account_title', __('Notifications'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<div class="ac-filters" style="justify-content: space-between">
    <div class="ac-chips">
        <a href="{{ route('dash.notifications') }}" class="ac-chip {{ $filter === 'all' ? 'is-on' : '' }}">{{ __('All') }}</a>
        <a href="{{ route('dash.notifications', ['filter' => 'unread']) }}" class="ac-chip {{ $filter === 'unread' ? 'is-on' : '' }}">{{ __('Unread') }}@if ($unread) ({{ $unread }})@endif</a>
    </div>
    @if ($unread > 0)
        <form method="POST" action="{{ route('dash.notifications.read-all') }}">@csrf<button type="submit" class="ac-btn ac-ghost ac-sm">{!! Ui::icon('check') !!}{{ __('Mark all as read') }}</button></form>
    @endif
</div>

<div class="ac-card">
    @forelse ($notifications as $n)
        @php $d = Ui::describe($n); @endphp
        <div class="ac-n-row {{ $n->read_at ? '' : 'is-new' }}">
            <div class="ac-grow">
                <div class="ac-n-title">{{ $d['title'] }}</div>
                @if ($d['body'] !== '')<div>{{ $d['body'] }}</div>@endif
                <div class="ac-muted">{{ $n->created_at?->diffForHumans() }}</div>
            </div>
            <span class="ac-icons">
                @if ($d['url'])<a href="{{ $d['url'] }}" class="ac-ic" title="{{ __('Open') }}" aria-label="{{ __('Open') }}">{!! Ui::icon('expand') !!}</a>@endif
                @unless ($n->read_at)
                    <form method="POST" action="{{ route('dash.notifications.read', $n) }}" class="ac-inline">@csrf<button type="submit" class="ac-ic" title="{{ __('Mark as read') }}" aria-label="{{ __('Mark as read') }}">{!! Ui::icon('check') !!}</button></form>
                @endunless
                <form method="POST" action="{{ route('dash.notifications.destroy', $n) }}" class="ac-inline">@csrf @method('DELETE')<button type="submit" class="ac-ic ac-ic-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">{!! Ui::icon('trash') !!}</button></form>
            </span>
        </div>
    @empty
        <div class="ac-empty">{!! Ui::icon('bell') !!}{{ __('No notifications yet.') }}</div>
    @endforelse
</div>
{{ $notifications->links('account.partials.pager') }}
@endsection
