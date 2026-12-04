@extends('layouts.account')

@section('title', __('Services'))
@section('account_title', __('Services'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<div class="ac-head" style="margin-bottom: 1rem">
    <p class="ac-sub" style="margin-top: 0">{{ __('Every service offered on BIMYON. Choose one to see the professionals who offer it.') }}</p>
</div>

<form method="GET" action="{{ route('dash.services') }}" class="ac-filters">
    <input type="search" name="q" value="{{ $q }}" class="ac-input" placeholder="{{ __('Search a service') }}" aria-label="{{ __('Search a service') }}" maxlength="80">
    <button type="submit" class="ac-btn ac-primary">{!! Ui::icon('search') !!}{{ __('Search') }}</button>
    @if ($q !== '')<a href="{{ route('dash.services') }}" class="ac-btn ac-ghost">{{ __('Reset') }}</a>@endif
</form>

@if ($categories->isEmpty() && ! $realEstate)
    <div class="ac-card"><div class="ac-empty">{!! Ui::icon('grid') !!}{{ __('No service matches your search.') }}</div></div>
@else
    <div class="ac-grid ac-g3">
        @foreach ($categories as $category)
            <div class="ac-card ac-cat">
                <a class="ac-tile" href="{{ $category->publicUrl() }}">
                    <span class="ac-tile-ic">{!! \App\Support\CategoryIcon::forCategory($category) !!}</span>
                    <div>
                        <b>{{ __($category->name) }}</b>
                        <span>{{ __(':count professional(s)', ['count' => (int) ($counts[$category->id] ?? 0)]) }}</span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    @if ($realEstate)
        <div class="ac-card" style="margin-top: 1rem">
            <a class="ac-tile" href="{{ $realEstate->publicUrl() }}" style="border: 0; padding: 0">
                <span class="ac-tile-ic">{!! \App\Support\CategoryIcon::svg('realestate') !!}</span>
                <div><b>{{ __($realEstate->name) }}</b><span>{{ __('Browse listings and contact the advertiser directly.') }}</span></div>
            </a>
        </div>
    @endif
@endif
@endsection
