@extends('layouts.account')

@section('title', __('Favourite professionals'))
@section('account_title', __('Favourite professionals'))

@section('account_content')
@php use App\Support\AccountUi as Ui; use App\Support\PublicSite; use App\Support\Uploads; @endphp

@if ($pros->isEmpty())
    <div class="ac-card"><div class="ac-empty">{!! Ui::icon('heart') !!}{{ __('You have not saved any professional yet.') }}<br>
        <a class="ac-more" href="{{ route('dash.services') }}">{{ __('Browse services') }}</a></div></div>
@else
    <div class="ac-grid ac-g3">
        @foreach ($pros as $pro)
            @php $p = $pro->tradespersonProfile; $public = PublicSite::publicProfile($pro) !== null; @endphp
            <div class="ac-card">
                <div class="ac-pro">
                    <span class="ac-avatar">@if ($pro->avatar_path)<img src="{{ Uploads::url($pro->avatar_path) }}" alt="">@else{{ PublicSite::initial($pro->name) }}@endif</span>
                    <div>
                        <b>{{ $pro->name }}</b>
                        <span>{{ $p?->city ? __($p->city) : '' }}</span>
                        @if ($p && (float) $p->rating_avg > 0)<span class="ac-stars">★ {{ number_format((float) $p->rating_avg, 1) }}</span>@endif
                    </div>
                </div>
                @if ($p && $p->services->isNotEmpty())
                    <div class="ac-chips" style="margin-top: .8rem">
                        @foreach ($p->services->take(4) as $svc)<span class="ac-chip">{{ $svc->category?->name ? __($svc->category->name) : '' }}</span>@endforeach
                    </div>
                @endif
                <div class="ac-tools" style="margin-top: 1rem">
                    @if ($public)<a class="ac-btn ac-primary ac-sm" href="{{ route('professionals.show', $pro) }}">{{ __('View profile') }}</a>@endif
                    <form method="POST" action="{{ route('dash.favorites.toggle', $pro) }}" class="ac-inline">
                        @csrf
                        <button type="submit" class="ac-btn ac-ghost ac-sm" title="{{ __('Remove from favourites') }}">{!! Ui::icon('heart') !!}{{ __('Remove') }}</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
