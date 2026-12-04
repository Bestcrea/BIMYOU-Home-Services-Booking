@extends('layouts.account')

@section('title', __('My reviews'))
@section('account_title', __('My reviews'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp

@if ($toReview->isNotEmpty())
    <div class="ac-card" style="margin-bottom: 1rem">
        <div class="ac-card-top"><h2>{{ __('Jobs waiting for your review') }}</h2></div>
        @foreach ($toReview as $b)
            <form method="POST" action="{{ route('dash.reviews.store', $b) }}" class="ac-form" style="padding: 1rem 0; border-top: 1px solid var(--ac-border)">
                @csrf
                <div class="ac-wide"><b>{{ $b->category?->name ? __($b->category->name) : '' }}</b> <span class="ac-muted">· {{ $b->tradesperson?->name }}</span></div>
                <div class="ac-field">
                    <label>{{ __('Rating') }}</label>
                    <div class="ac-rate" role="radiogroup" aria-label="{{ __('Rating') }}">
                        @for ($i = 5; $i >= 1; $i--)
                            <input type="radio" name="rating" id="r{{ $b->id }}-{{ $i }}" value="{{ $i }}" required>
                            <label for="r{{ $b->id }}-{{ $i }}" title="{{ $i }}">★</label>
                        @endfor
                    </div>
                    @error('rating')<span class="ac-err">{{ $message }}</span>@enderror
                </div>
                <div class="ac-field ac-wide">
                    <label for="c{{ $b->id }}">{{ __('Comment') }}</label>
                    <textarea id="c{{ $b->id }}" name="comment" class="ac-textarea" maxlength="1000" placeholder="{{ __('Tell others how it went (optional)') }}"></textarea>
                </div>
                <div class="ac-wide"><button type="submit" class="ac-btn ac-primary">{!! Ui::icon('send') !!}{{ __('Publish my review') }}</button></div>
            </form>
        @endforeach
    </div>
@endif

<div class="ac-card">
    <div class="ac-card-top"><h2>{{ __('Reviews I wrote') }}</h2></div>
    @forelse ($reviews as $r)
        <div class="ac-n-row">
            <div class="ac-grow">
                <div class="ac-n-title">{{ $r->tradesperson?->name ?? __('Deleted user') }} <span class="ac-stars">{{ str_repeat('★', (int) $r->rating) }}{{ str_repeat('☆', 5 - (int) $r->rating) }}</span></div>
                @if ($r->comment)<div class="ac-muted">{{ $r->comment }}</div>@endif
                <div class="ac-muted">{{ $r->booking?->category?->name ? __($r->booking->category->name) : '' }} · {{ $r->created_at?->format('Y-m-d') }}</div>
            </div>
        </div>
    @empty
        <div class="ac-empty">{!! Ui::icon('star') !!}{{ __('You have not written any review yet.') }}</div>
    @endforelse
</div>
@endsection
