@extends('layouts.guest', ['title' => __('Sign in')])

@section('guest_content')
<h1 class="mb-1 text-2xl font-bold leading-snug text-bimyon-ink">{{ __('Welcome back') }}</h1>
<p class="mb-6 text-sm text-bimyon-muted">{{ __('Sign in to your BIMYON account') }}</p>

<style>
    .lg-tabs { display: none; gap: .25rem; padding: .3rem; background: #EEF1F7; border-radius: 1rem; }
    .lg-js .lg-tabs { display: grid; grid-template-columns: 1fr 1fr; }
    .lg-js .lg-or { display: none; }
    .lg-tab { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; padding: .7rem .5rem; border: 0; border-radius: .8rem; background: transparent; font: inherit; font-weight: 700; color: #6B7690; cursor: pointer; transition: background .2s, color .2s, box-shadow .2s; }
    .lg-tab:hover { color: #0E1B3D; }
    .lg-tab.is-active { background: #fff; color: #0E1B3D; box-shadow: 0 2px 8px rgba(20,40,100,.12); }
    .lg-tab:focus-visible { outline: 3px solid rgba(194,161,94,.5); outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { .lg-tab { transition: none; } }
</style>

<form data-once method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    @php($loginByPhone = old('phone') !== null && old('phone') !== '' || $errors->has('phone'))
    <div class="lg-tabs" role="tablist" aria-label="{{ __('Sign in') }}">
        <button type="button" role="tab" id="lg-tab-email" data-mode="email" aria-controls="lg-email" aria-selected="{{ $loginByPhone ? 'false' : 'true' }}" class="lg-tab {{ $loginByPhone ? '' : 'is-active' }}">
            @include('public.partials.icon', ['icon' => 'envelope', 'iconSize' => 'h-5 w-5']) {{ __('Email') }}
        </button>
        <button type="button" role="tab" id="lg-tab-phone" data-mode="phone" aria-controls="lg-phone" aria-selected="{{ $loginByPhone ? 'true' : 'false' }}" class="lg-tab {{ $loginByPhone ? 'is-active' : '' }}">
            @include('public.partials.icon', ['icon' => 'chat', 'iconSize' => 'h-5 w-5']) {{ __('Phone') }}
        </button>
    </div>
    <div id="lg-email" class="lg-field" role="tabpanel" aria-labelledby="lg-tab-email">
        <label for="email" class="field-label">{{ __('Email') }}</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" dir="ltr"
               class="field text-start" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email') <p id="email-error" class="field-error">{{ __($message) }}</p> @enderror
    </div>
    <p class="lg-or text-center text-xs font-bold text-bimyon-muted">{{ __('or') }}</p>
    <div id="lg-phone" class="lg-field" role="tabpanel" aria-labelledby="lg-tab-phone">
        <label for="phone" class="field-label">{{ __('Phone') }}</label>
        <input type="tel" name="phone" id="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" dir="ltr"
               class="field text-start" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
        @error('phone') <p id="phone-error" class="field-error">{{ __($message) }}</p> @enderror
    </div>
    <div>
        <label for="password" class="field-label">{{ __('Password') }}</label>
        <input type="password" name="password" id="password" required autocomplete="current-password" dir="ltr"
               class="field text-start" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        @error('password') <p id="password-error" class="field-error">{{ __($message) }}</p> @enderror
        <p class="mt-2 text-end text-sm">
            <a href="{{ route('password.request') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Forgot your password?') }}</a>
        </p>
    </div>
    <button type="submit" class="btn btn-lg btn-gold w-full">{{ __('Sign in') }}</button>
</form>
<p class="mt-5 text-center text-sm text-bimyon-muted">
    {{ __('No account?') }} <a href="{{ route('register.client') }}" class="font-bold text-imperial-blue hover:underline">{{ __('Register') }}</a>
</p>
<script>
(function () {
    var form = document.querySelector('form[action="{{ route('login') }}"]');
    if (!form) return;
    form.classList.add('lg-js');
    var tabs = [].slice.call(form.querySelectorAll('.lg-tab'));
    var fields = { email: document.getElementById('lg-email'), phone: document.getElementById('lg-phone') };
    function set(mode, focus) {
        tabs.forEach(function (t) {
            var on = t.getAttribute('data-mode') === mode;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
        });
        Object.keys(fields).forEach(function (key) {
            var on = key === mode, input = fields[key].querySelector('input');
            fields[key].hidden = !on;
            input.disabled = !on;
            if (on && focus) input.focus();
        });
    }
    tabs.forEach(function (t) {
        t.addEventListener('click', function () { set(t.getAttribute('data-mode'), true); });
        t.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                e.preventDefault();
                set(t.getAttribute('data-mode') === 'email' ? 'phone' : 'email', false);
                form.querySelector('.lg-tab.is-active').focus();
            }
        });
    });
    set(form.querySelector('.lg-tab.is-active').getAttribute('data-mode'), false);
})();
</script>
@endsection
