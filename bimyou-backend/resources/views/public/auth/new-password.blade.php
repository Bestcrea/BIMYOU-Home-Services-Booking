@extends('layouts.guest', ['title' => __('Choose a new password')])

@section('guest_content')
<h1 class="mb-1 text-xl font-bold leading-snug text-bimyon-ink">{{ __('Choose a new password') }}</h1>
<p class="mb-5 text-sm text-bimyon-muted">{{ __('Your code is verified. Enter your new password below.') }}</p>

<form data-once method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <div>
        <label for="password" class="field-label">{{ __('New password') }}</label>
        <input type="password" name="password" id="password" required autofocus minlength="8" autocomplete="new-password" dir="ltr"
               class="field text-start" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
        <p id="password-hint" class="mt-1.5 text-xs text-bimyon-muted">{{ __('At least 8 characters.') }}</p>
        @error('password') <p id="password-error" class="field-error">{{ __($message) }}</p> @enderror
    </div>
    <div>
        <label for="password_confirmation" class="field-label">{{ __('Confirm new password') }}</label>
        <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password" dir="ltr"
               class="field text-start">
    </div>
    <button type="submit" class="btn btn-lg btn-gold w-full">{{ __('Reset password') }}</button>
</form>
@endsection
