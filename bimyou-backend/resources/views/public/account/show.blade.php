@extends('layouts.public')

@section('title', __('Your account'))

@section('content')
@php
    $roleLabel = match ($user->role) {
        \App\Enums\UserRole::Client => __('Client'),
        \App\Enums\UserRole::Tradesperson => __('Tradesperson'),
        default => __('Administrator'),
    };
    $hasDashboard = in_array($user->role, [\App\Enums\UserRole::Client, \App\Enums\UserRole::Tradesperson], true);
@endphp
@include('public.partials.page-header', ['pageTitle' => __('Your account'), 'pageSubtitle' => __('Manage your details and password.')])
<div class="mx-auto max-w-3xl space-y-8 px-4 py-12 sm:px-6">
    @include('public.partials.form-errors')

    <section class="card p-6 sm:p-8" aria-labelledby="account-details">
        <h2 id="account-details" class="text-xl font-bold text-bimyon-ink">{{ __('Your details') }}</h2>
        <dl class="mt-5 grid gap-5 sm:grid-cols-2">
            <div class="min-w-0">
                <dt class="text-sm text-bimyon-muted">{{ __('Full name') }}</dt>
                <dd class="mt-1 break-words font-bold text-bimyon-ink">{{ $user->name }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-sm text-bimyon-muted">{{ __('Role') }}</dt>
                <dd class="mt-1"><span class="chip">{{ $roleLabel }}</span></dd>
            </div>
            @if ($user->email)
                <div class="min-w-0">
                    <dt class="text-sm text-bimyon-muted">{{ __('Email') }}</dt>
                    <dd class="mt-1 break-all font-bold text-bimyon-ink"><span dir="ltr" class="inline-block text-start">{{ $user->email }}</span></dd>
                </div>
            @endif
            @if ($user->phone)
                <div class="min-w-0">
                    <dt class="text-sm text-bimyon-muted">{{ __('Phone') }}</dt>
                    <dd class="mt-1 font-bold text-bimyon-ink"><span dir="ltr" class="inline-block text-start">{{ $user->phone }}</span></dd>
                </div>
            @endif
        </dl>
        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-bimyon-line pt-6">
            @if ($hasDashboard)
                <a href="{{ route('dashboard') }}" class="btn btn-primary">{{ __('Go to dashboard') }}</a>
            @endif
            @if ($isStaff)
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">{{ __('Open admin panel') }}</a>
            @endif
            <form data-once method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline">{{ __('Sign out') }}</button>
            </form>
        </div>
    </section>

    <section class="card p-6 sm:p-8" aria-labelledby="account-password">
        <h2 id="account-password" class="text-xl font-bold text-bimyon-ink">{{ __('Change password') }}</h2>
        <p class="mt-1 text-sm text-bimyon-muted">{{ __('Changing your password signs you out of every other browser and of the BIMYON apps.') }}</p>

        <form data-once method="POST" action="{{ route('account.password') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="field-label">{{ __('Current password') }}</label>
                <input type="password" name="current_password" id="current_password" required autocomplete="current-password" dir="ltr"
                       class="field text-start" @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
                @error('current_password') <p id="current_password-error" class="field-error">{{ __($message) }}</p> @enderror
            </div>
            <div>
                <label for="password" class="field-label">{{ __('New password') }}</label>
                <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password" dir="ltr"
                       class="field text-start" aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                <p id="password-hint" class="mt-1.5 text-xs text-bimyon-muted">{{ __('At least 8 characters.') }}</p>
                @error('password') <p id="password-error" class="field-error">{{ __($message) }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="field-label">{{ __('Confirm new password') }}</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password" dir="ltr"
                       class="field text-start">
            </div>
            <button type="submit" class="btn btn-lg btn-gold w-full sm:w-auto">{{ __('Update password') }}</button>
        </form>
    </section>
</div>
@include('public.partials.submit-guard')
@endsection
