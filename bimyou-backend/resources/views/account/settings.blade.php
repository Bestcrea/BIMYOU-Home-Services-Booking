@extends('layouts.account')

@section('title', __('Settings'))
@section('account_title', __('Settings'))

@section('account_content')
@php
    use App\Support\AccountUi as Ui;
    use App\Support\Uploads;
    $avatar = Uploads::url($user->avatar_path);
    $locales = ['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'];
    $isClient = $user->role === \App\Enums\UserRole::Client;
@endphp

<div class="ac-grid ac-g2" style="align-items: start">
    <div style="display: grid; gap: 1rem">
        @if ($isClient)
            <div class="ac-card">
                <div class="ac-card-top"><h2>{{ __('Profile photo') }}</h2></div>
                <div class="ac-photo">
                    <span class="ac-avatar">@if ($avatar)<img src="{{ $avatar }}" alt="">@else{{ \App\Support\PublicSite::initial($user->name) }}@endif</span>
                    <form method="POST" action="{{ route('dash.profile.avatar') }}" enctype="multipart/form-data" class="ac-tools">
                        @csrf
                        <input type="file" name="avatar" class="ac-input" accept="image/jpeg,image/png,image/webp" required aria-label="{{ __('Photo') }}" style="max-width: 16rem">
                        <button type="submit" class="ac-btn ac-primary">{!! Ui::icon('upload') !!}{{ __('Upload') }}</button>
                    </form>
                    @if ($avatar)<form method="POST" action="{{ route('dash.profile.avatar.remove') }}">@csrf @method('DELETE')<button type="submit" class="ac-btn ac-danger">{!! Ui::icon('trash') !!}</button></form>@endif
                </div>
                @error('avatar')<p class="ac-err">{{ $message }}</p>@enderror
            </div>
        @endif

        <form method="POST" action="{{ route('dash.settings.update') }}" class="ac-card">
            @csrf @method('PUT')
            <div class="ac-card-top"><h2>{{ __('My details') }}</h2></div>
            <div class="ac-form" style="grid-template-columns: minmax(0, 1fr)">
                <div class="ac-field"><label for="name">{{ __('Name') }}</label><input id="name" name="name" class="ac-input" value="{{ old('name', $user->name) }}" maxlength="120" required>@error('name')<span class="ac-err">{{ $message }}</span>@enderror</div>
                <div class="ac-field"><label>{{ __('Email') }}</label><input class="ac-input" value="{{ $user->email }}" disabled dir="ltr"></div>
                <div class="ac-field"><label for="phone">{{ __('Phone') }}</label><input id="phone" name="phone" class="ac-input" value="{{ old('phone', $user->phone) }}" maxlength="40" dir="ltr" inputmode="tel">@error('phone')<span class="ac-err">{{ $message }}</span>@enderror</div>
                @if ($isClient)
                    <div class="ac-field"><label for="default_city">{{ __('City') }}</label>
                        <select id="default_city" name="default_city" class="ac-select"><option value="">—</option>
                            @foreach ($cities as $c)<option value="{{ $c }}" @selected(old('default_city', $clientProfile?->default_city) === $c)>{{ __($c) }}</option>@endforeach
                        </select>@error('default_city')<span class="ac-err">{{ $message }}</span>@enderror</div>
                    <div class="ac-field"><label for="default_address">{{ __('Address') }}</label><input id="default_address" name="default_address" class="ac-input" value="{{ old('default_address', $clientProfile?->default_address) }}" maxlength="500">@error('default_address')<span class="ac-err">{{ $message }}</span>@enderror</div>
                @endif
            </div>
            <div class="ac-form-foot"><button type="submit" class="ac-btn ac-primary">{!! Ui::icon('check') !!}{{ __('Save') }}</button></div>
        </form>

        <div class="ac-card">
            <div class="ac-card-top"><h2>{{ __('Appearance and language') }}</h2></div>
            <p class="ac-sub">{{ __('The dark mode and the language are remembered on this device.') }}</p>
            <div class="ac-tools">
                <button type="button" class="ac-btn ac-ghost" onclick="document.getElementById('ac-theme').click()">{!! Ui::icon('moon') !!}{{ __('Dark mode') }}</button>
                @foreach ($locales as $code => $name)
                    <a href="{{ route('locale.switch', $code) }}" class="ac-btn {{ app()->getLocale() === $code ? 'ac-primary' : 'ac-ghost' }}" lang="{{ $code }}">{{ $name }}</a>
                @endforeach
            </div>
        </div>
    </div>

    <div style="display: grid; gap: 1rem">
        <form method="POST" action="{{ route('dash.settings.password') }}" class="ac-card">
            @csrf @method('PUT')
            <div class="ac-card-top"><h2>{{ __('Change password') }}</h2></div>
            <div class="ac-form" style="grid-template-columns: minmax(0, 1fr)">
                <div class="ac-field"><label for="current_password">{{ __('Current password') }}</label><input id="current_password" type="password" name="current_password" class="ac-input" autocomplete="current-password" required>@error('current_password')<span class="ac-err">{{ $message }}</span>@enderror</div>
                <div class="ac-field"><label for="password">{{ __('New password') }}</label><input id="password" type="password" name="password" class="ac-input" autocomplete="new-password" required>@error('password')<span class="ac-err">{{ $message }}</span>@enderror</div>
                <div class="ac-field"><label for="password_confirmation">{{ __('Confirm password') }}</label><input id="password_confirmation" type="password" name="password_confirmation" class="ac-input" autocomplete="new-password" required></div>
            </div>
            <div class="ac-form-foot"><button type="submit" class="ac-btn ac-primary">{!! Ui::icon('shield') !!}{{ __('Update password') }}</button></div>
        </form>

        <form method="POST" action="{{ route('dash.settings.destroy') }}" class="ac-card" onsubmit="return confirm(@js(__('Delete your account? This cannot be undone.')))">
            @csrf @method('DELETE')
            <div class="ac-card-top"><h2>{{ __('Delete my account') }}</h2></div>
            <p class="ac-sub">{{ __('Your personal data is removed. Finish or cancel your open bookings first.') }}</p>
            <div class="ac-field"><label for="delete_password">{{ __('Password') }}</label><input id="delete_password" type="password" name="delete_password" class="ac-input" autocomplete="current-password" required>@error('delete_password')<span class="ac-err">{{ $message }}</span>@enderror</div>
            <div class="ac-form-foot"><button type="submit" class="ac-btn ac-danger">{!! Ui::icon('trash') !!}{{ __('Delete my account') }}</button></div>
        </form>
    </div>
</div>
@endsection
