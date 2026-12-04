@extends('layouts.account')

@section('title', __('My spaces'))
@section('account_title', __('My spaces'))

@section('account_content')
@php
    use App\Enums\UserRole;
    use App\Support\AccountUi as Ui;

    $spaces = [
        UserRole::Client->value => ['label' => __('Client space'), 'text' => __('Find and book trusted tradespeople and look for a property.'), 'icon' => 'user'],
        UserRole::Tradesperson->value => ['label' => __('Professional space'), 'text' => __('Offer your services and win new clients.'), 'icon' => 'wrench'],
        UserRole::Agent->value => ['label' => __('Real estate agent space'), 'text' => __('Publish apartments, houses and land and receive visit requests.'), 'icon' => 'building'],
    ];
@endphp

<p class="ac-sub">{{ __('One account, several spaces: switch whenever you want, without creating a second account.') }}</p>

<div class="ac-grid ac-g3" style="margin-bottom: 1rem">
    @foreach ($spaces as $value => $space)
        @php $has = in_array(UserRole::from($value), $owned, true); $current = $user->role->value === $value; @endphp
        <article class="ac-card">
            <div class="ac-card-top"><h2>{!! Ui::icon($space['icon']) !!} {{ $space['label'] }}</h2>
                @if ($current)<span class="ac-pill ac-p-ok">{{ __('Current space') }}</span>@endif
            </div>
            <p class="ac-muted">{{ $space['text'] }}</p>
            @if ($has && ! $current)
                <form method="POST" action="{{ route('account.spaces.switch') }}">
                    @csrf
                    <input type="hidden" name="role" value="{{ $value }}">
                    <button type="submit" class="ac-btn ac-gold">{!! Ui::icon('swap') !!}{{ __('Switch to this space') }}</button>
                </form>
            @elseif (! $has)
                <details @if ($errors->any() && old('_space') === $value) open @endif>
                    <summary class="ac-btn ac-ghost">{!! Ui::icon('plus') !!}{{ __('Add this space') }}</summary>
                    <form method="POST" action="{{ route('account.spaces.enable', $value) }}" class="ac-form" style="margin-top: .8rem; grid-template-columns: 1fr" novalidate>
                        @csrf
                        <input type="hidden" name="_space" value="{{ $value }}">
                        @if ($value === UserRole::Tradesperson->value)
                            <div class="ac-field">
                                <label for="sp-cat">{{ __('Primary trade') }}</label>
                                <select class="ac-select" id="sp-cat" name="category_id" required>
                                    <option value="">{{ __('Select a category') }}</option>
                                    @foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach
                                </select>
                                @error('category_id')<small style="color: var(--ac-bad, #b91c1c)">{{ __($message) }}</small>@enderror
                            </div>
                        @endif
                        @if ($value === UserRole::Agent->value)
                            <div class="ac-field"><label for="sp-agency">{{ __('Agency name') }}</label><input class="ac-input" id="sp-agency" name="agency_name" maxlength="160" value="{{ old('agency_name') }}"></div>
                        @endif
                        <div class="ac-field"><label for="sp-{{ $value }}-address">{{ __('Address') }}</label><input class="ac-input" id="sp-{{ $value }}-address" name="address" maxlength="500" value="{{ old('address') }}" @if ($value !== UserRole::Client->value) required @endif>
                            @error('address')<small style="color: var(--ac-bad, #b91c1c)">{{ __($message) }}</small>@enderror</div>
                        <div class="ac-field"><label for="sp-{{ $value }}-city">{{ __('City') }}</label><input class="ac-input" id="sp-{{ $value }}-city" name="city" maxlength="120" value="{{ old('city') }}" @if ($value !== UserRole::Client->value) required @endif>
                            @error('city')<small style="color: var(--ac-bad, #b91c1c)">{{ __($message) }}</small>@enderror</div>
                        <button type="submit" class="ac-btn ac-gold">{{ __('Create this space') }}</button>
                    </form>
                </details>
            @endif
        </article>
    @endforeach
</div>
@error('role')<div class="ac-flash ac-flash-bad" role="alert">{{ __($message) }}</div>@enderror
@endsection
