@extends('layouts.guest', ['title' => __('Reset your password')])

@section('guest_content')
<h1 class="mb-1 text-xl font-bold leading-snug text-bimyon-ink">{{ __('Reset your password') }}</h1>
<p class="mb-5 text-sm text-bimyon-muted">{{ __('Enter the code we sent you to continue.') }}</p>

<form data-once method="POST" action="{{ route('password.verify') }}" class="space-y-4">
    @csrf
    <div>
        <label for="contact" class="field-label">{{ __('Email') }}</label>
        <input type="email" name="contact" id="contact" value="{{ old('contact', session('password_reset_contact')) }}" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" dir="ltr"
               class="field text-start" @error('contact') aria-invalid="true" aria-describedby="contact-error" @enderror>
        @error('contact') <p id="contact-error" class="field-error">{{ __($message) }}</p> @enderror
    </div>
    <div>
        <label for="code" class="field-label">{{ __('Verification code') }}</label>
        <input type="text" name="code" id="code" required autofocus autocomplete="one-time-code" inputmode="numeric" spellcheck="false" maxlength="32" dir="ltr"
               class="field text-center text-lg tracking-widest" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
        @error('code') <p id="code-error" class="field-error">{{ __($message) }}</p> @enderror
    </div>
    <button type="submit" class="btn btn-lg btn-gold w-full">{{ __('Verify code') }}</button>
</form>
<p class="mt-5 text-center text-sm text-bimyon-muted">
    {{ __('Did not receive a code?') }} <a href="{{ route('password.request') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Request a new code') }}</a>
</p>
@endsection
