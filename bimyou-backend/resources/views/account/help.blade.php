@extends('layouts.account')

@section('title', __('Help'))
@section('account_title', __('Help'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<div class="ac-grid ac-g21">
    <div>
        @foreach ($groups as $group)
            <div class="ac-card ac-faq" style="margin-bottom: 1rem">
                <div class="ac-card-top"><h2>{{ $group['title'] }}</h2></div>
                @foreach ($group['items'] as $item)
                    <details><summary>{{ $item['q'] }}</summary><p>{{ $item['a'] }}</p></details>
                @endforeach
            </div>
        @endforeach
    </div>
    <div>
        <div class="ac-card">
            <div class="ac-card-top"><h2>{{ __('Need more help?') }}</h2></div>
            <p class="ac-sub">{{ __('Our team reads every message.') }}</p>
            <a href="{{ route('dash.support') }}" class="ac-btn ac-primary">{!! Ui::icon('support') !!}{{ __('Contact support') }}</a>
        </div>
    </div>
</div>
@endsection
