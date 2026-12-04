@extends('layouts.guest', ['title' => __('Verify your account')])

@section('guest_content')
<h1 class="mb-1 text-2xl font-bold leading-snug text-bimyon-ink">{{ __('Verify your account') }}</h1>
<p class="mb-6 text-sm text-bimyon-muted">{{ $pending['channel'] === 'phone' ? __('Enter the 6-digit code we sent to your phone.') : __('Enter the 6-digit code we sent to your email.') }}</p>

<form data-once method="POST" action="{{ route('verify-otp') }}" class="space-y-4">
    @csrf
    @if ($pending['email'])
        <input type="hidden" name="email" value="{{ $pending['email'] }}">
    @endif
    @if ($pending['phone'])
        <input type="hidden" name="phone" value="{{ $pending['phone'] }}">
    @endif
    <div>
        <label for="code" class="field-label">{{ __('Verification code') }}</label>
        <input type="text" name="code" id="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" dir="ltr"
               class="field text-center text-lg tracking-widest" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
        @error('code') <p id="code-error" class="field-error">{{ __($message) }}</p> @enderror
    </div>
    <button type="submit" class="btn btn-lg btn-gold w-full">{{ __('Verify & continue') }}</button>
</form>

<form data-once method="POST" action="{{ route('verify-otp.resend') }}" class="mt-4 text-center">
    @csrf
    @if ($pending['email'])
        <input type="hidden" name="email" value="{{ $pending['email'] }}">
    @endif
    @if ($pending['phone'])
        <input type="hidden" name="phone" value="{{ $pending['phone'] }}">
    @endif
    <button type="submit" class="text-sm font-bold text-imperial-blue hover:underline">{{ __('Resend code') }}</button>
</form>
@endsection
