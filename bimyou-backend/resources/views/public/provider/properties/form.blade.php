@extends('layouts.account')

@php
    use App\Support\AccountUi as Ui;
    $editing = $property !== null;
    $value = fn (string $key, mixed $default = null) => old($key, $editing ? ($property->{$key} ?? $default) : $default);
    $priceValue = old('price', $editing ? number_format($property->price_minor / 100, 2, '.', '') : '');
    $selectedAmenities = old('amenities', $editing ? ($property->amenities ?? []) : []);
    $currentType = old('property_type', $editing ? $property->property_type->value : \App\Enums\PropertyType::Apartment->value);
    $currentListing = old('listing_type', $editing ? $property->listing_type->value : \App\Enums\PropertyListingType::Sale->value);
    $existingImages = $editing ? $property->images : collect();
    $roomless = collect($propertyTypes)->reject(fn ($t) => $t->hasRooms())->map(fn ($t) => $t->value)->values();
@endphp

@section('title', $editing ? __('Edit property') : __('Add a property'))
@section('account_title', $editing ? __('Edit property') : __('Add a property'))

@section('account_content')
<p class="ac-sub" style="margin: 0 0 1rem">{{ __('Your listing is reviewed by our team before it appears on the site.') }}</p>

@if ($errors->any())
    <div class="ac-flash ac-flash-bad" role="alert">
        <ul style="margin: 0; padding-inline-start: 1.2rem">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form data-once method="POST" enctype="multipart/form-data" style="display: grid; gap: 1rem; max-width: 56rem"
      action="{{ $editing ? route('provider.properties.update', $property->id) : route('provider.properties.store') }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <section class="ac-card">
        <div class="ac-card-top"><h2>{{ __('The offer') }}</h2></div>
        <div class="ac-form">
            <div class="ac-field ac-wide">
                <label for="title">{{ __('Title') }}</label>
                <input type="text" name="title" id="title" value="{{ $value('title') }}" required minlength="5" maxlength="160" class="ac-input" placeholder="{{ __('e.g. Bright 3-bedroom apartment near the sea') }}">
            </div>
            <div class="ac-field">
                <label for="listing_type">{{ __('Offer') }}</label>
                <select name="listing_type" id="listing_type" class="ac-select" required>
                    @foreach ($listingTypes as $type)
                        <option value="{{ $type->value }}" @selected($currentListing === $type->value)>{{ __($type->label()) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ac-field">
                <label for="property_type">{{ __('Property type') }}</label>
                <select name="property_type" id="property_type" class="ac-select" required>
                    @foreach ($propertyTypes as $type)
                        <option value="{{ $type->value }}" @selected($currentType === $type->value)>{{ __($type->label()) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ac-field ac-wide">
                <label for="price">{{ __('Price') }} (<span id="price-unit">{{ $currentListing === 'rent' ? __('per month') : __('total') }}</span>)</label>
                <input type="text" name="price" id="price" value="{{ $priceValue }}" required inputmode="decimal" dir="ltr" class="ac-input" style="text-align: start" placeholder="850000">
            </div>
            <div class="ac-field ac-wide">
                <label for="description">{{ __('Description') }}</label>
                <textarea name="description" id="description" rows="6" required minlength="20" maxlength="5000" class="ac-textarea">{{ $value('description') }}</textarea>
            </div>
        </div>
    </section>

    <section class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Location') }}</h2></div>
        <div class="ac-form">
            <div class="ac-field">
                <label for="city">{{ __('City') }}</label>
                <input type="text" name="city" id="city" list="city-list" value="{{ $value('city') }}" required maxlength="80" class="ac-input">
                <datalist id="city-list">@foreach ($cities as $city)<option value="{{ $city }}"></option>@endforeach</datalist>
            </div>
            <div class="ac-field">
                <label for="district">{{ __('District') }}</label>
                <input type="text" name="district" id="district" value="{{ $value('district') }}" maxlength="120" class="ac-input">
            </div>
            <div class="ac-field ac-wide">
                <label for="address">{{ __('Address (private, only you see it)') }}</label>
                <input type="text" name="address" id="address" value="{{ $value('address') }}" maxlength="255" class="ac-input">
            </div>
            <details class="ac-wide">
                <summary style="cursor: pointer; font-weight: 700; color: var(--ac-accent)">{{ __('Map coordinates (optional)') }}</summary>
                <p class="ac-hint" style="margin: .5rem 0">{{ __('Add the latitude and longitude to show a map on your listing.') }}</p>
                <div class="ac-form">
                    <div class="ac-field">
                        <label for="lat">{{ __('Latitude') }}</label>
                        <input type="text" name="lat" id="lat" value="{{ $value('lat') }}" inputmode="decimal" dir="ltr" class="ac-input" style="text-align: start" placeholder="33.5731">
                    </div>
                    <div class="ac-field">
                        <label for="lng">{{ __('Longitude') }}</label>
                        <input type="text" name="lng" id="lng" value="{{ $value('lng') }}" inputmode="decimal" dir="ltr" class="ac-input" style="text-align: start" placeholder="-7.5898">
                    </div>
                </div>
            </details>
        </div>
    </section>

    <section class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Details') }}</h2></div>
        <div class="ac-form">
            <div class="ac-field">
                <label for="surface_m2">{{ __('Living area (m²)') }}</label>
                <input type="number" name="surface_m2" id="surface_m2" value="{{ $value('surface_m2') }}" min="1" inputmode="numeric" dir="ltr" class="ac-input" style="text-align: start">
            </div>
            <div class="ac-field">
                <label for="land_area_m2">{{ __('Land area (m²)') }}</label>
                <input type="number" name="land_area_m2" id="land_area_m2" value="{{ $value('land_area_m2') }}" min="1" inputmode="numeric" dir="ltr" class="ac-input" style="text-align: start">
            </div>
            <div class="ac-field">
                <label for="year_built">{{ __('Year built') }}</label>
                <input type="number" name="year_built" id="year_built" value="{{ $value('year_built') }}" min="1800" inputmode="numeric" dir="ltr" class="ac-input" style="text-align: start">
            </div>
            <div class="ac-wide" data-rooms>
                <div class="ac-form">
                    <div class="ac-field">
                        <label for="bedrooms">{{ __('Bedrooms') }}</label>
                        <input type="number" name="bedrooms" id="bedrooms" value="{{ $value('bedrooms') }}" min="0" max="50" inputmode="numeric" dir="ltr" class="ac-input" style="text-align: start">
                    </div>
                    <div class="ac-field">
                        <label for="bathrooms">{{ __('Bathrooms') }}</label>
                        <input type="number" name="bathrooms" id="bathrooms" value="{{ $value('bathrooms') }}" min="0" max="50" inputmode="numeric" dir="ltr" class="ac-input" style="text-align: start">
                    </div>
                    <div class="ac-field">
                        <label for="floor">{{ __('Floor') }}</label>
                        <input type="number" name="floor" id="floor" value="{{ $value('floor') }}" min="-5" max="200" inputmode="numeric" dir="ltr" class="ac-input" style="text-align: start">
                    </div>
                </div>
            </div>
            <fieldset class="ac-wide" style="border: 0; padding: 0; margin: 0">
                <legend style="font-size: .84rem; font-weight: 700; margin-bottom: .4rem">{{ __('Amenities') }}</legend>
                <div class="ac-chips">
                    @foreach ($amenityOptions as $amenity)
                        <label class="ac-chip" style="gap: .4rem; cursor: pointer">
                            <input type="checkbox" name="amenities[]" value="{{ $amenity->value }}" @checked(in_array($amenity->value, (array) $selectedAmenities, true))>
                            {{ __($amenity->label()) }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>
    </section>

    <section class="ac-card">
        <div class="ac-card-top"><h2>{{ __('Photos') }}</h2></div>
        @if ($existingImages->isNotEmpty())
            <div class="ac-gallery" style="margin-bottom: 1rem">
                @foreach ($existingImages as $image)
                    <label class="ac-shot" style="display: block; cursor: pointer">
                        <img src="{{ $image->url() }}" alt="" loading="lazy">
                        <span style="display: flex; gap: .4rem; padding: .5rem .7rem; font-size: .8rem">
                            <input type="checkbox" name="remove_image_ids[]" value="{{ $image->id }}" @checked(in_array($image->id, array_map('intval', (array) old('remove_image_ids', [])), true))> {{ __('Remove') }}
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
        <div class="ac-field">
            <label for="images">{{ __('Add photos') }}</label>
            <input type="file" name="images[]" id="images" accept="image/jpeg,image/png,image/webp" multiple class="ac-input">
            <span class="ac-hint">{{ __('Up to :count photos, :size MB each (JPG, PNG or WebP). The first photo is the cover.', ['count' => $maxImages, 'size' => (int) floor($maxImageKb / 1024)]) }}</span>
        </div>
    </section>

    <div class="ac-tools">
        <button type="submit" class="ac-btn ac-gold">{!! Ui::icon('check') !!}{{ $editing ? __('Save and send for review') : __('Submit for review') }}</button>
        <a href="{{ route('provider.properties.index') }}" class="ac-btn ac-ghost">{{ __('Cancel') }}</a>
    </div>
</form>
<script>
(function () {
    var roomless = @json($roomless);
    var type = document.getElementById('property_type');
    var listing = document.getElementById('listing_type');
    var rooms = document.querySelector('[data-rooms]');
    var unit = document.getElementById('price-unit');
    var labels = { rent: @json(__('per month')), sale: @json(__('total')) };
    function sync() {
        if (rooms) rooms.hidden = roomless.indexOf(type.value) !== -1;
        if (unit) unit.textContent = labels[listing.value] || labels.sale;
    }
    type.addEventListener('change', sync);
    listing.addEventListener('change', sync);
    sync();
})();
</script>
@include('public.partials.submit-guard')
@endsection
