@extends('layouts.account')

@section('title', __('Portfolio'))
@section('account_title', __('Portfolio'))

@section('account_content')
@php use App\Support\AccountUi as Ui; @endphp

<form method="POST" action="{{ route('dash.portfolio.store') }}" enctype="multipart/form-data" class="ac-card" style="margin-bottom: 1rem">
    @csrf
    <div class="ac-card-top"><h2>{{ __('Photos of your work') }}</h2><span class="ac-pill ac-p-info">{{ $images->count() }} / {{ $limit }}</span></div>
    <p class="ac-sub">{{ __('Show clients what you can do. JPG, PNG or WebP, up to 4 MB each.') }}</p>
    <div class="ac-form">
        <div class="ac-field"><label for="images">{{ __('Photos') }}</label><input id="images" type="file" name="images[]" class="ac-input" accept="image/jpeg,image/png,image/webp" multiple required>
            @error('images')<span class="ac-err">{{ $message }}</span>@enderror @error('images.*')<span class="ac-err">{{ $message }}</span>@enderror</div>
        <div class="ac-field"><label for="caption">{{ __('Caption') }} <span class="ac-hint">({{ __('optional') }})</span></label><input id="caption" name="caption" class="ac-input" maxlength="160" value="{{ old('caption') }}">@error('caption')<span class="ac-err">{{ $message }}</span>@enderror</div>
    </div>
    <div class="ac-form-foot"><button type="submit" class="ac-btn ac-primary" @disabled($images->count() >= $limit)>{!! Ui::icon('upload') !!}{{ __('Add to my portfolio') }}</button></div>
</form>

@if ($images->isEmpty())
    <div class="ac-card"><div class="ac-empty">{!! Ui::icon('image') !!}{{ __('Your portfolio is empty. Add photos of your best work.') }}</div></div>
@else
    <div class="ac-gallery">
        @foreach ($images as $img)
            <figure class="ac-shot" style="margin: 0">
                <img src="{{ $img->url() }}" alt="{{ $img->caption ?: __('Portfolio photo') }}" loading="lazy">
                <form method="POST" action="{{ route('dash.portfolio.destroy', $img) }}" onsubmit="return confirm(@js(__('Remove this photo?')))">@csrf @method('DELETE')<button type="submit" class="ac-ic ac-ic-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">{!! Ui::icon('trash') !!}</button></form>
                <figcaption>
                    <form method="POST" action="{{ route('dash.portfolio.update', $img) }}" style="display: flex; gap: .3rem">
                        @csrf @method('PUT')
                        <input name="caption" class="ac-input" style="height: 2.2rem; min-height: 0; font-size: .8rem" value="{{ $img->caption }}" maxlength="160" placeholder="{{ __('Caption') }}" aria-label="{{ __('Caption') }}">
                        <button type="submit" class="ac-ic" title="{{ __('Save') }}" aria-label="{{ __('Save') }}">{!! Ui::icon('check') !!}</button>
                    </form>
                </figcaption>
            </figure>
        @endforeach
    </div>
@endif
@endsection
