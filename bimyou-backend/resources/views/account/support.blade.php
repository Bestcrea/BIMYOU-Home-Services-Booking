@extends('layouts.account')

@section('title', __('Support'))
@section('account_title', __('Support'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<div class="ac-grid ac-g21">
    <form method="POST" action="{{ route('dash.support.send') }}" class="ac-card">
        @csrf
        <div class="ac-card-top"><h2>{{ __('Contact the BIMYON team') }}</h2></div>
        <p class="ac-sub">{{ __('Describe your question or problem. Your name and contact details are added automatically.') }}</p>
        <div class="ac-form" style="grid-template-columns: minmax(0, 1fr)">
            <div class="ac-field"><label for="subject">{{ __('Subject') }}</label><input id="subject" name="subject" class="ac-input" value="{{ old('subject') }}" maxlength="160" required>@error('subject')<span class="ac-err">{{ $message }}</span>@enderror</div>
            <div class="ac-field"><label for="message">{{ __('Message') }}</label><textarea id="message" name="message" class="ac-textarea" style="min-height: 10rem" minlength="10" maxlength="3000" required>{{ old('message') }}</textarea>@error('message')<span class="ac-err">{{ $message }}</span>@enderror</div>
        </div>
        <div class="ac-form-foot"><button type="submit" class="ac-btn ac-primary">{!! Ui::icon('send') !!}{{ __('Send') }}</button></div>
    </form>

    <div class="ac-card">
        <div class="ac-card-top"><h2>{{ __('My requests') }}</h2></div>
        @forelse ($history as $m)
            @php
                [$label, $cls] = match ($m->status) {
                    \App\Enums\ContactMessageStatus::New => [__('Sent'), 'ac-p-info'],
                    \App\Enums\ContactMessageStatus::Read => [__('Seen by the team'), 'ac-p-warn'],
                    default => [__('Closed'), 'ac-p-ok'],
                };
            @endphp
            <div class="ac-n-row">
                <div class="ac-grow"><div class="ac-n-title">{{ $m->subject ?: __('Message') }}</div><div class="ac-muted">{{ \Illuminate\Support\Str::limit($m->message, 80) }}</div><div class="ac-muted">{{ $m->created_at?->format('Y-m-d H:i') }}</div></div>
                <span class="ac-pill {{ $cls }}">{{ $label }}</span>
            </div>
        @empty
            <div class="ac-empty">{!! Ui::icon('support') !!}{{ __('You have not contacted the team yet.') }}</div>
        @endforelse
        <p class="ac-hint" style="margin-top: .8rem">{!! Ui::icon('help') !!} <a class="ac-more" href="{{ route('dash.help') }}">{{ __('Read the help centre first') }}</a></p>
    </div>
</div>
@endsection
