@extends('layouts.account')

@section('title', __('Agency profile'))
@section('account_title', __('Agency profile'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp
<div class="ac-card">
    <p class="ac-sub">{{ __('This information is shown to clients on your listings.') }}</p>
    <form method="POST" action="{{ route('dash.agent.profile.update') }}" class="ac-form" novalidate>
        @csrf
        @method('PUT')
        @foreach ([
            ['agency_name', __('Agency name'), 'text', 160],
            ['license_number', __('Licence number'), 'text', 80],
            ['whatsapp', __('WhatsApp number'), 'tel', 40],
            ['years_experience', __('Years of experience'), 'number', null],
            ['address', __('Address'), 'text', 500],
            ['city', __('City'), 'text', 120],
        ] as [$name, $label, $type, $max])
            <div class="ac-field">
                <label for="{{ $name }}">{{ $label }}</label>
                <input class="ac-input" type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $profile?->{$name}) }}" @if ($max) maxlength="{{ $max }}" @else min="0" max="80" @endif @if (in_array($type, ['tel', 'number'], true)) dir="ltr" @endif @error($name) aria-invalid="true" @enderror>
                @error($name)<small style="color: var(--ac-bad, #b91c1c)">{{ __($message) }}</small>@enderror
            </div>
        @endforeach
        <div class="ac-field ac-wide">
            <label for="bio">{{ __('Presentation') }}</label>
            <textarea class="ac-textarea" id="bio" name="bio" rows="5" maxlength="2000">{{ old('bio', $profile?->bio) }}</textarea>
            @error('bio')<small style="color: var(--ac-bad, #b91c1c)">{{ __($message) }}</small>@enderror
        </div>
        <div class="ac-wide"><button type="submit" class="ac-btn ac-gold">{!! Ui::icon('check') !!}{{ __('Save') }}</button></div>
    </form>
</div>
@endsection
