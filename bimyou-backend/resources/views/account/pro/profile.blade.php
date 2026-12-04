@extends('layouts.account')

@section('title', __('Profile and photo'))
@section('account_title', __('Profile and photo'))

@section('account_content')
@php use App\Support\AccountUi as Ui; use App\Support\Uploads; $avatar = Uploads::url($user->avatar_path); @endphp

<div class="ac-card" style="margin-bottom: 1rem">
    <div class="ac-card-top"><h2>{{ __('Profile photo') }}</h2></div>
    <div class="ac-photo">
        <span class="ac-avatar">@if ($avatar)<img src="{{ $avatar }}" alt="">@else{{ \App\Support\PublicSite::initial($user->name) }}@endif</span>
        <form method="POST" action="{{ route('dash.profile.avatar') }}" enctype="multipart/form-data" class="ac-tools">
            @csrf
            <input type="file" name="avatar" class="ac-input" accept="image/jpeg,image/png,image/webp" required aria-label="{{ __('Photo') }}" style="max-width: 18rem">
            <button type="submit" class="ac-btn ac-primary">{!! Ui::icon('upload') !!}{{ __('Upload') }}</button>
        </form>
        @if ($avatar)
            <form method="POST" action="{{ route('dash.profile.avatar.remove') }}">@csrf @method('DELETE')<button type="submit" class="ac-btn ac-danger">{!! Ui::icon('trash') !!}{{ __('Remove') }}</button></form>
        @endif
    </div>
    <p class="ac-hint" style="margin-top: .6rem">{{ __('JPG, PNG or WebP, up to 2 MB. A clear face photo builds trust.') }}</p>
    @error('avatar')<p class="ac-err">{{ $message }}</p>@enderror
</div>

<form method="POST" action="{{ route('dash.profile.update') }}" class="ac-card">
    @csrf @method('PUT')
    <div class="ac-card-top"><h2>{{ __('About you') }}</h2></div>
    <div class="ac-form">
        <div class="ac-field"><label for="name">{{ __('Name') }}</label><input id="name" name="name" class="ac-input" value="{{ old('name', $user->name) }}" required maxlength="120">@error('name')<span class="ac-err">{{ $message }}</span>@enderror</div>
        <div class="ac-field"><label for="phone">{{ __('Phone') }}</label><input id="phone" name="phone" class="ac-input" value="{{ old('phone', $user->phone) }}" maxlength="40" dir="ltr" inputmode="tel">@error('phone')<span class="ac-err">{{ $message }}</span>@enderror</div>
        <div class="ac-field ac-wide"><label for="bio">{{ __('About you') }}</label><textarea id="bio" name="bio" class="ac-textarea" maxlength="2000" placeholder="{{ __('Present your experience, your specialities and the way you work.') }}">{{ old('bio', $profile->bio) }}</textarea>@error('bio')<span class="ac-err">{{ $message }}</span>@enderror</div>
        <div class="ac-field"><label for="city">{{ __('City') }}</label>
            <select id="city" name="city" class="ac-select">
                <option value="">—</option>
                @foreach ($cities as $c)<option value="{{ $c }}" @selected(old('city', $profile->city) === $c)>{{ __($c) }}</option>@endforeach
                @if ($profile->city && ! in_array($profile->city, $cities, true))<option value="{{ $profile->city }}" selected>{{ $profile->city }}</option>@endif
            </select>@error('city')<span class="ac-err">{{ $message }}</span>@enderror</div>
        <div class="ac-field"><label for="address">{{ __('Address') }}</label><input id="address" name="address" class="ac-input" value="{{ old('address', $profile->address) }}" maxlength="500">@error('address')<span class="ac-err">{{ $message }}</span>@enderror</div>
        <div class="ac-field"><label for="years_experience">{{ __('Years of experience') }}</label><input id="years_experience" type="number" min="0" max="80" name="years_experience" class="ac-input" value="{{ old('years_experience', $profile->years_experience) }}">@error('years_experience')<span class="ac-err">{{ $message }}</span>@enderror</div>
        <div class="ac-field"><label for="service_radius_km">{{ __('Service radius (km)') }}</label><input id="service_radius_km" type="number" min="1" max="200" name="service_radius_km" class="ac-input" value="{{ old('service_radius_km', $profile->service_radius_km) }}">@error('service_radius_km')<span class="ac-err">{{ $message }}</span>@enderror</div>
    </div>
    <div class="ac-form-foot"><button type="submit" class="ac-btn ac-primary">{!! Ui::icon('check') !!}{{ __('Save') }}</button></div>
</form>
@endsection
