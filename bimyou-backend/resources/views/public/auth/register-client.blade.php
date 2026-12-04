@extends('layouts.guest', ['title' => __('Register')])

@section('guest_content')
<h1 class="mb-1 text-xl font-bold leading-snug text-bimyon-ink">{{ __('Create your account') }}</h1>
<p class="mb-5 text-sm text-bimyon-muted">{{ __('Book trusted tradespeople in minutes') }}</p>

<form data-once data-wizard method="POST" action="{{ route('register.client') }}" novalidate>
    @csrf
    @include('public.auth.partials.wizard-progress', ['labels' => [__('About you'), __('Your account'), __('Confirmation')]])

    <section class="wizard-step" aria-labelledby="step-1">
        <h2 id="step-1" class="wizard-title">{{ __('About you') }}</h2>
        <div>
            <label for="name" class="field-label">{{ __('Last name and first name') }}</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required autocomplete="name" maxlength="255"
                   class="field" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name') <p id="name-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="address" class="field-label">{{ __('Address') }}</label>
            <input type="text" name="address" id="address" value="{{ old('address') }}" required autocomplete="street-address" maxlength="500"
                   class="field" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
            @error('address') <p id="address-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
        <div>
            <label for="city" class="field-label">{{ __('City') }}</label>
            <input type="text" name="city" id="city" value="{{ old('city') }}" required autocomplete="address-level2" maxlength="120"
                   class="field" @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
            @error('city') <p id="city-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
    </section>

    <section class="wizard-step" aria-labelledby="step-2">
        <h2 id="step-2" class="wizard-title">{{ __('Your account') }}</h2>
        <div>
            <label for="email" class="field-label">{{ __('Email') }}</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" dir="ltr" maxlength="255"
                   class="field text-start" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p id="email-error" class="field-error">{{ __($message) }}</p> @enderror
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

    <section class="wizard-step" aria-labelledby="step-3">
        <h2 id="step-3" class="wizard-title">{{ __('Confirmation') }}</h2>
        <div>
            <div class="consent-box @error('privacy_consent') has-error @enderror">
                <input type="checkbox" name="privacy_consent" id="privacy_consent" value="1" required @checked(old('privacy_consent'))
                       @error('privacy_consent') aria-invalid="true" aria-describedby="privacy_consent-error" @enderror>
                <label for="privacy_consent">
                    {!! __('I agree to the processing of my personal data in accordance with the :privacy and the :terms.', [
                        'privacy' => '<a href="'.e(route('privacy')).'" target="_blank" rel="noopener">'.e(__('Privacy policy')).'</a>',
                        'terms' => '<a href="'.e(route('terms')).'" target="_blank" rel="noopener">'.e(__('Terms of service')).'</a>',
                    ]) !!}
                </label>
            </div>
            @error('privacy_consent') <p id="privacy_consent-error" class="field-error">{{ __($message) }}</p> @enderror
        </div>
    </section>

    @include('public.auth.partials.wizard-actions', ['submit' => __('Create account')])
</form>
<p class="mt-5 text-center text-sm text-bimyon-muted">
    {{ __('Are you a tradesperson?') }} <a href="{{ route('register.tradesperson') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Register as a pro') }}</a>
</p>
<p class="mt-2 text-center text-sm text-bimyon-muted">
    {{ __('Already registered?') }} <a href="{{ route('login') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Sign in') }}</a>
</p>
@include('public.auth.partials.wizard')
@endsection
