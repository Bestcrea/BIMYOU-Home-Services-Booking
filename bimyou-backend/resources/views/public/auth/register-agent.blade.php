@extends('layouts.guest', ['title' => __('Register as an agent')])

@section('guest_content')
<h1 class="mb-1 text-xl font-bold leading-snug text-bimyon-ink">{{ __('Join as a real estate agent') }}</h1>
<p class="mb-5 text-sm text-bimyon-muted">{{ __('Publish your listings and meet buyers and tenants') }}</p>

<form data-once data-wizard method="POST" action="{{ route('register.agent') }}" novalidate>
    @csrf
    @include('public.auth.partials.wizard-progress', ['labels' => [__('About you'), __('Your agency'), __('Your account')]])

    <section class="wizard-step" aria-labelledby="step-1">
        <h2 id="step-1" class="wizard-title">{{ __('About you') }}</h2>
        <div>
            <label for="name" class="field-label">{{ __('Last name and first name') }}</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required autocomplete="name" maxlength="255" class="field" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name') <p id="name-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="address" class="field-label">{{ __('Address') }}</label>
            <input type="text" name="address" id="address" value="{{ old('address') }}" required autocomplete="street-address" maxlength="500" class="field" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
            @error('address') <p id="address-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="city" class="field-label">{{ __('City') }}</label>
            <input type="text" name="city" id="city" value="{{ old('city') }}" required autocomplete="address-level2" maxlength="120" class="field" @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
            @error('city') <p id="city-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
    </section>

    <section class="wizard-step" aria-labelledby="step-2">
        <h2 id="step-2" class="wizard-title">{{ __('Your agency') }}</h2>
        <div>
            <label for="agency_name" class="field-label">{{ __('Agency name (optional)') }}</label>
            <input type="text" name="agency_name" id="agency_name" value="{{ old('agency_name') }}" maxlength="160" class="field" @error('agency_name') aria-invalid="true" aria-describedby="agency_name-error" @enderror>
            @error('agency_name') <p id="agency_name-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="license_number" class="field-label">{{ __('Licence number (optional)') }}</label>
            <input type="text" name="license_number" id="license_number" value="{{ old('license_number') }}" maxlength="80" class="field" @error('license_number') aria-invalid="true" aria-describedby="license_number-error" @enderror>
            @error('license_number') <p id="license_number-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="whatsapp" class="field-label">{{ __('WhatsApp number (optional)') }}</label>
            <input type="tel" name="whatsapp" id="whatsapp" value="{{ old('whatsapp') }}" dir="ltr" maxlength="40" inputmode="tel" class="field text-start" @error('whatsapp') aria-invalid="true" aria-describedby="whatsapp-error" @enderror>
            @error('whatsapp') <p id="whatsapp-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="years_experience" class="field-label">{{ __('Years of experience') }}</label>
            <input type="number" name="years_experience" id="years_experience" value="{{ old('years_experience', 1) }}" dir="ltr" min="0" max="80" inputmode="numeric" class="field text-start" @error('years_experience') aria-invalid="true" aria-describedby="years_experience-error" @enderror>
            @error('years_experience') <p id="years_experience-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="bio" class="field-label">{{ __('Presentation (optional)') }}</label>
            <textarea name="bio" id="bio" rows="3" maxlength="2000" class="field" @error('bio') aria-invalid="true" aria-describedby="bio-error" @enderror>{{ old('bio') }}</textarea>
            @error('bio') <p id="bio-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
    </section>

    <section class="wizard-step" aria-labelledby="step-3">
        <h2 id="step-3" class="wizard-title">{{ __('Your account') }}</h2>
        <div>
            <label for="email" class="field-label">{{ __('Email') }}</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required dir="ltr" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="255" class="field text-start" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p id="email-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="field-label">{{ __('Phone (optional)') }}</label>
            <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" dir="ltr" autocomplete="tel" maxlength="32" inputmode="tel" class="field text-start" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
            @error('phone') <p id="phone-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="password" class="field-label">{{ __('Password') }}</label>
            <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password" dir="ltr"
                   class="field text-start" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            <p class="mt-1 text-xs text-bimyon-muted">{{ __('At least 8 characters.') }}</p>
            @error('password') <p id="password-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="field-label">{{ __('Confirm password') }}</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password" dir="ltr"
                   data-mismatch="{{ __('Passwords do not match.') }}"
                   class="field text-start" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
            @error('password_confirmation') <p id="password_confirmation-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
    </section>

    @include('public.auth.partials.wizard-actions', ['submit' => __('Create agent account')])
</form>
<p class="mt-5 text-center text-sm text-bimyon-muted">
    {{ __('Other account type?') }} <a href="{{ route('register') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Choose again') }}</a>
</p>
<p class="mt-2 text-center text-sm text-bimyon-muted">
    {{ __('Already registered?') }} <a href="{{ route('login') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Sign in') }}</a>
</p>
@include('public.auth.partials.wizard')
@endsection
