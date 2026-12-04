@extends('layouts.account')

@section('title', __('Missions I offer'))
@section('account_title', __('Missions I offer'))

@section('account_content')
@php
    use App\Enums\PriceType;
    use App\Support\AccountUi as Ui;
    use App\Support\PublicSite;
    use App\Support\Uploads;
    $e = $editing;
    $action = $e ? route('dash.my-services.update', $e) : route('dash.my-services.store');
    $priceValue = old('price', $e && $e->base_price > 0 ? rtrim(rtrim(number_format($e->base_price / 100, 2, '.', ''), '0'), '.') : '');
    $type = old('price_type', $e?->price_type?->value ?? PriceType::Fixed->value);
    $coverNow = $e && filled($e->cover_path) ? Uploads::url($e->cover_path) : null;
@endphp

<div class="ac-card" style="margin-bottom: 1.25rem">
    <div class="ac-card-top">
        <h2>{{ __('Missions I offer') }}</h2>
        @if ($e)
            <a href="{{ route('dash.my-services') }}#service-form" class="ac-btn ac-primary ac-sm">{!! Ui::icon('plus') !!}{{ __('Add a mission') }}</a>
        @endif
    </div>

    @if ($services->isEmpty())
        <div class="ac-empty">{!! Ui::icon('tag') !!}{{ __('You have not added a service yet.') }}<br>{{ __('Add the services you offer with their prices so clients can find you.') }}</div>
    @else
        <div class="ac-tablewrap">
            <table class="ac-table">
                <thead><tr><th>{{ __('Service') }}</th><th>{{ __('Price') }}</th><th>{{ __('Status') }}</th><th class="ac-end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @foreach ($services as $s)
                    <tr>
                        <td>
                            <div class="ac-mrow">
                                <span class="ac-mthumb">@if (filled($s->cover_path))<img src="{{ Uploads::url($s->cover_path) }}" alt="" loading="lazy">@else{!! Ui::icon('image') !!}@endif</span>
                                <span>
                                    <b>{{ $s->title ?: ($s->category?->name ? __($s->category->name) : '—') }}</b>
                                    @if ($s->title)<span class="ac-muted" style="display:block">{{ $s->category?->name ? __($s->category->name) : '' }}</span>@endif
                                    @if ($s->city)<span class="ac-muted" style="display:block">{{ $s->city }}</span>@endif
                                </span>
                            </div>
                        </td>
                        <td class="ac-nowrap">{{ PublicSite::priceLabel($s->price_type, (int) $s->base_price) }}</td>
                        <td><span class="ac-pill {{ $s->is_active ? 'ac-p-ok' : 'ac-p-mute' }}">{{ $s->is_active ? __('Visible') : __('Hidden') }}</span></td>
                        <td class="ac-end"><span class="ac-icons">
                            <a href="{{ route('dash.my-services', ['edit' => $s->id]) }}#service-form" class="ac-ic" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">{!! Ui::icon('edit') !!}</a>
                            <form method="POST" action="{{ route('dash.my-services.toggle', $s) }}" class="ac-inline">@csrf<button type="submit" class="ac-ic" title="{{ $s->is_active ? __('Hide') : __('Show') }}" aria-label="{{ $s->is_active ? __('Hide') : __('Show') }}">{!! Ui::icon('eye') !!}</button></form>
                            <form method="POST" action="{{ route('dash.my-services.destroy', $s) }}" class="ac-inline" onsubmit="return confirm(@js(__('Remove this service?')))">@csrf @method('DELETE')<button type="submit" class="ac-ic ac-ic-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">{!! Ui::icon('trash') !!}</button></form>
                        </span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<form method="POST" action="{{ $action }}" class="ac-card ac-mform" id="service-form" enctype="multipart/form-data">
    @csrf
    @if ($e) @method('PUT') @endif

    <div class="ac-card-top">
        <div>
            <h2>{{ $e ? __('Edit the mission') : __('Add a mission') }}</h2>
            <p class="ac-muted" style="margin: .2rem 0 0; font-size: .85rem">{{ __('Clients see this mission on the Services page of the website.') }}</p>
        </div>
        @if ($e)<a class="ac-btn ac-ghost ac-sm" href="{{ route('dash.my-services') }}">{{ __('Cancel') }}</a>@endif
    </div>

    {{-- 1. Mission details --}}
    <section class="ac-fsec">
        <div class="ac-fsec-h"><span class="ac-fsec-n">1</span><div><h3>{{ __('Mission details') }}</h3></div></div>
        <div class="ac-form">
            <div class="ac-field"><label for="category_id">{{ __('Category') }}</label>
                <select id="category_id" name="category_id" class="ac-select" required>
                    <option value="">—</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $e?->category_id) === $c->id)>{{ __($c->name) }}</option>@endforeach
                </select>@error('category_id')<span class="ac-err">{{ $message }}</span>@enderror</div>
            <div class="ac-field"><label for="title">{{ __('Title') }}</label><input id="title" name="title" class="ac-input" maxlength="120" value="{{ old('title', $e?->title) }}" placeholder="{{ __('e.g. Leak repair and bathroom installation') }}">@error('title')<span class="ac-err">{{ $message }}</span>@enderror</div>
            <div class="ac-field ac-wide"><label for="description">{{ __('Description') }}</label><textarea id="description" name="description" class="ac-textarea" maxlength="2000" placeholder="{{ __('What is included, materials, conditions…') }}">{{ old('description', $e?->description) }}</textarea>@error('description')<span class="ac-err">{{ $message }}</span>@enderror</div>
        </div>
    </section>

    {{-- 2. Cover --}}
    <section class="ac-fsec">
        <div class="ac-fsec-h"><span class="ac-fsec-n">2</span><div><h3>{{ __('Cover image') }}</h3><p>{{ __('JPG, PNG or WebP, up to 4 MB. Shown on the Services page of the website.') }}</p></div></div>
        <div class="ac-cover">
            <label class="ac-drop" for="cover" id="cover-drop">
                <img id="cover-preview" alt="" @if ($coverNow) src="{{ $coverNow }}" @else hidden @endif>
                <span class="ac-drop-msg" id="cover-msg" @if ($coverNow) hidden @endif>{!! Ui::icon('image') !!}<b>{{ __('Click to choose an image') }}</b><small>JPG · PNG · WebP</small></span>
                <span class="ac-drop-change" id="cover-change" @if (! $coverNow) hidden @endif>{!! Ui::icon('edit') !!}{{ __('Change the image') }}</span>
            </label>
            <input id="cover" type="file" name="cover" class="ac-sr" accept="image/jpeg,image/png,image/webp">
            @if ($coverNow)
                <label class="ac-check"><input type="checkbox" name="remove_cover" value="1"> {{ __('Remove the cover image') }}</label>
            @endif
            @error('cover')<span class="ac-err">{{ $message }}</span>@enderror
        </div>
    </section>

    {{-- 3. Pricing --}}
    <section class="ac-fsec">
        <div class="ac-fsec-h"><span class="ac-fsec-n">3</span><div><h3>{{ __('Pricing') }}</h3></div></div>
        <div class="ac-field">
            <label id="price-type-label">{{ __('Price type') }}</label>
            <div class="ac-seg" role="radiogroup" aria-labelledby="price-type-label">
                @foreach (['hourly' => __('Per hour'), 'fixed' => __('Fixed price'), 'quote' => __('Quote on request')] as $value => $label)
                    <label class="ac-seg-o"><input type="radio" name="price_type" value="{{ $value }}" @checked($type === $value) required><span>{{ $label }}</span></label>
                @endforeach
            </div>
            @error('price_type')<span class="ac-err">{{ $message }}</span>@enderror
        </div>
        <div class="ac-field" id="price-field" style="max-width: 20rem; margin-top: .9rem">
            <label for="price">{{ __('Price') }}</label>
            <div class="ac-affix"><input id="price" name="price" type="number" step="0.01" min="0" class="ac-input" value="{{ $priceValue }}" dir="ltr" inputmode="decimal"><span>{{ PublicSite::currencyLabel() }}</span></div>
            @error('price')<span class="ac-err">{{ $message }}</span>@enderror
        </div>
        {{-- The platform commission is added on top of the professional's price: it is never deducted twice. --}}
        <p class="ac-muted" id="price-preview" data-pct="{{ $commissionPct ?? \App\Support\Pricing::pct() }}" data-currency="{{ PublicSite::currencyLabel() }}"
           data-t="{{ __('The client will pay :total (your price :base + :pct% platform commission). You receive :base.') }}" style="margin-top: .6rem" aria-live="polite"></p>
    </section>

    {{-- Photos of the mission --}}
    <section class="ac-fsec">
        <div class="ac-fsec-h"><span class="ac-fsec-n">4</span><div><h3>{{ __('Photos') }}</h3><p>{{ __('Up to 8 photos (JPG, PNG or WebP, 4 MB each).') }}</p></div></div>
        @if ($e && $e->images->isNotEmpty())
            <div class="ac-tools" style="margin-bottom: .8rem">
                @foreach ($e->images as $img)
                    <label class="ac-check" style="flex-direction: column; align-items: center; gap: .3rem">
                        <img src="{{ Uploads::url($img->path) }}" alt="" style="width: 5rem; height: 5rem; object-fit: cover; border-radius: .6rem" loading="lazy">
                        <span><input type="checkbox" name="remove_image_ids[]" value="{{ $img->id }}"> {{ __('Remove') }}</span>
                    </label>
                @endforeach
            </div>
        @endif
        <input id="images" type="file" name="images[]" class="ac-input" accept="image/jpeg,image/png,image/webp" multiple>
        @error('images')<span class="ac-err">{{ $message }}</span>@enderror
        @error('images.*')<span class="ac-err">{{ $message }}</span>@enderror
    </section>

    {{-- Contact and availability --}}
    <section class="ac-fsec">
        <div class="ac-fsec-h"><span class="ac-fsec-n">5</span><div><h3>{{ __('Contact and availability') }}</h3><p>{{ __('Shown to clients on your mission. Empty fields use your account phone number.') }}</p></div></div>
        <div class="ac-form">
            <div class="ac-field"><label for="phone">{{ __('Phone') }}</label><input id="phone" name="phone" type="tel" class="ac-input" maxlength="40" dir="ltr" value="{{ old('phone', $e?->phone) }}">@error('phone')<span class="ac-err">{{ $message }}</span>@enderror</div>
            <div class="ac-field"><label for="whatsapp">{{ __('WhatsApp number') }}</label><input id="whatsapp" name="whatsapp" type="tel" class="ac-input" maxlength="40" dir="ltr" value="{{ old('whatsapp', $e?->whatsapp) }}">@error('whatsapp')<span class="ac-err">{{ $message }}</span>@enderror</div>
            <div class="ac-field ac-wide"><label for="availability">{{ __('Availability') }}</label><input id="availability" name="availability" class="ac-input" maxlength="255" value="{{ old('availability', $e?->availability) }}" placeholder="{{ __('e.g. Monday to Saturday, 8:00 to 18:00') }}">@error('availability')<span class="ac-err">{{ $message }}</span>@enderror</div>
        </div>
    </section>

    {{-- 4. Location --}}
    <section class="ac-fsec">
        <div class="ac-fsec-h"><span class="ac-fsec-n">6</span><div><h3>{{ __('Location') }}</h3></div></div>
        <div class="ac-form">
            <div class="ac-field"><label for="city">{{ __('City') }}</label>
                <select id="city" name="city" class="ac-select"><option value="">—</option>
                    @foreach ($cities as $c)<option value="{{ $c }}" @selected(old('city', $e?->city) === $c)>{{ __($c) }}</option>@endforeach
                </select>@error('city')<span class="ac-err">{{ $message }}</span>@enderror</div>
            <div class="ac-field"><label for="address">{{ __('Address') }}</label><input id="address" name="address" class="ac-input" maxlength="500" value="{{ old('address', $e?->address) }}">@error('address')<span class="ac-err">{{ $message }}</span>@enderror</div>
        </div>
    </section>

    <div class="ac-form-foot ac-mfoot">
        @if ($e)<a class="ac-btn ac-ghost" href="{{ route('dash.my-services') }}">{{ __('Cancel') }}</a>@endif
        <button type="submit" class="ac-btn ac-primary">{!! Ui::icon($e ? 'check' : 'plus') !!}{{ $e ? __('Save') : __('Publish this mission') }}</button>
    </div>
</form>

@push('scripts')
<script>
(function () {
    var field = document.getElementById('price-field');
    var radios = document.querySelectorAll('input[name=price_type]');
    function sync() {
        var v = (document.querySelector('input[name=price_type]:checked') || {}).value;
        field.hidden = v === 'quote';
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
    sync();

    var price = document.getElementById('price'), prev = document.getElementById('price-preview');
    function preview() {
        var v = parseFloat(price.value), type = (document.querySelector('input[name=price_type]:checked') || {}).value;
        if (!v || v <= 0 || type === 'quote') { prev.textContent = ''; return; }
        var pct = parseFloat(prev.dataset.pct), cents = Math.round(v * 100), total = cents + Math.round(cents * pct / 100);
        var fmt = function (c) { return (c / 100).toFixed(2).replace(/\.00$/, '') + ' ' + prev.dataset.currency; };
        prev.textContent = prev.dataset.t.replace(/:total/g, fmt(total)).replace(/:base/g, fmt(cents)).replace(':pct', String(pct).replace(/\.0+$/, ''));
    }
    price.addEventListener('input', preview); radios.forEach(function (r) { r.addEventListener('change', preview); }); preview();

    var input = document.getElementById('cover'), img = document.getElementById('cover-preview');
    var msg = document.getElementById('cover-msg'), change = document.getElementById('cover-change');
    if (input) {
        input.addEventListener('change', function () {
            var f = input.files && input.files[0];
            if (!f || !/^image\//.test(f.type)) { return; }
            img.src = URL.createObjectURL(f);
            img.hidden = false; msg.hidden = true; change.hidden = false;
        });
    }
})();
</script>
@endpush
@endsection
