@extends('layouts.guest', ['title' => __('Forgot your password?')])

@section('guest_content')
<h1 class="mb-1 text-2xl font-bold leading-snug text-bimyon-ink">{{ __('Forgot your password?') }}</h1>
<p class="mb-6 text-sm text-bimyon-muted">{{ __('Enter the email of your account and we will send you a verification code.') }}</p>

<form data-once method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <div>
        <label for="contact" class="field-label">{{ __('Email') }}</label>
        <input type="email" name="contact" id="contact" value="{{ old('contact') }}" required autofocus autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" dir="ltr"
               class="field text-start" @error('contact') aria-invalid="true" aria-describedby="contact-error" @enderror>
        @error('contact') <p id="contact-error" class="field-error">{{ __($message) }}</p> @enderror
    </div>
    <button type="submit" class="btn btn-lg btn-gold w-full">{{ __('Send reset code') }}</button>
</form>
<p class="mt-5 text-center text-sm text-bimyon-muted">
    <a href="{{ route('login') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Back to sign in') }}</a>
</p>
@endsection
