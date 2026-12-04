@extends('layouts.account')

@section('title', __('Customer reviews'))
@section('account_title', __('Customer reviews'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
@if ($reviews->isEmpty())
    <div class="ac-card"><div class="ac-empty">{!! Ui::icon('star') !!}{{ __('No reviews yet. Clients whose visit you accepted can rate you.') }}</div></div>
@else
    <div style="display: grid; gap: 1rem">
        @foreach ($reviews as $review)
            <article class="ac-card">
                <div class="ac-card-top">
                    <b>{{ $review->client?->name }}</b>
                    <span class="ac-pill ac-p-warn" dir="ltr">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                </div>
                @if ($review->comment)<p style="margin: 0; white-space: pre-line">{{ $review->comment }}</p>@endif
                <p class="ac-muted" style="margin: .5rem 0 0" dir="ltr">{{ $review->created_at->format('Y-m-d') }}</p>
            </article>
        @endforeach
    </div>
    {{ $reviews->links('account.partials.pager') }}
@endif
@endsection
