@extends('layouts.account')

@section('title', __('My properties'))
@section('account_title', __('My properties'))

@section('account_content')
@php
    use App\Enums\PropertyStatus;
    use App\Support\AccountUi as Ui;
@endphp
<div class="ac-head" style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1rem">
    <p class="ac-sub" style="margin: 0; max-width: 40rem">{{ __('Publish properties and land for sale or rent. Every listing is reviewed by our team before it goes live.') }}</p>
    <div class="ac-tools">
        <a href="{{ route('provider.properties.inquiries') }}" class="ac-btn ac-ghost">
            {!! Ui::icon('mail') !!}{{ __('Inquiries') }}
            @if ($newInquiries > 0)<span class="ac-badge" style="position: static">{{ $newInquiries }}</span>@endif
        </a>
        <a href="{{ route('provider.properties.create') }}" class="ac-btn ac-primary">{!! Ui::icon('plus') !!}{{ __('Add a property') }}</a>
    </div>
</div>

@if ($listings->isEmpty())
    <div class="ac-card">
        <div class="ac-empty">
            {!! Ui::icon('building') !!}
            <b style="display: block; color: var(--ac-text)">{{ __('You have not published any property yet.') }}</b>
            {{ __('Add your first property or plot of land: it takes a few minutes.') }}<br>
            <a href="{{ route('provider.properties.create') }}" class="ac-btn ac-gold" style="margin-top: 1rem">{{ __('Add a property') }}</a>
        </div>
    </div>
@else
    <div style="display: grid; gap: 1rem">
        @foreach ($listings as $listing)
            @php
                $cover = $listing->coverUrl();
                $pill = match ($listing->status) {
                    PropertyStatus::Published => 'ac-p-ok',
                    PropertyStatus::Pending => 'ac-p-warn',
                    PropertyStatus::Rejected => 'ac-p-bad',
                    default => 'ac-p-mute',
                };
            @endphp
            <article class="ac-card ac-prop">
                <div class="ac-prop-img">
                    @if ($cover)<img src="{{ $cover }}" alt="" loading="lazy">@else<span>{!! Ui::icon('building') !!}</span>@endif
                </div>
                <div class="ac-grow">
                    <div class="ac-chips" style="margin-bottom: .4rem">
                        <span class="ac-pill {{ $pill }}">{{ __($listing->status->label()) }}</span>
                        <span class="ac-pill ac-p-info">{{ __($listing->listing_type->label()) }}</span>
                        <span class="ac-muted">{{ __($listing->property_type->label()) }}</span>
                    </div>
                    <h2 style="margin: 0; font-size: 1.1rem; font-weight: 800" dir="auto">{{ $listing->title }}</h2>
                    <p class="ac-muted" style="margin: .2rem 0">{{ $listing->locationLabel() }} · <b style="color: var(--ac-accent)">{{ $listing->priceLabel() }}</b></p>
                    <p class="ac-muted" style="margin: 0">
                        {{ __('Views: :count', ['count' => $listing->views_count]) }} ·
                        {{ __('Inquiries: :count', ['count' => $listing->inquiries_count]) }}
                        @if ($listing->new_inquiries_count > 0)<b style="color: #B42318">({{ __(':count new', ['count' => $listing->new_inquiries_count]) }})</b>@endif
                    </p>
                    @if ($listing->status === PropertyStatus::Rejected && $listing->rejection_reason)
                        <p class="ac-notice" style="margin: .6rem 0 0">{{ __('Reason:') }} {{ $listing->rejection_reason }}</p>
                    @endif
                </div>
                <div class="ac-icons ac-prop-actions">
                    @if ($listing->isPublished())
                        <a href="{{ route('properties.show', $listing->slug) }}" class="ac-ic" title="{{ __('View') }}" aria-label="{{ __('View') }}">{!! Ui::icon('eye') !!}</a>
                    @endif
                    @if ($listing->status !== PropertyStatus::Archived)
                        <a href="{{ route('provider.properties.edit', $listing->id) }}" class="ac-ic" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">{!! Ui::icon('edit') !!}</a>
                        <form method="POST" action="{{ route('provider.properties.archive', $listing->id) }}" class="ac-inline" onsubmit="return confirm({{ json_encode(__('Archive this listing? It will no longer be visible on the site.')) }})">
                            @csrf
                            <button type="submit" class="ac-ic" title="{{ __('Mark as sold / rented') }}" aria-label="{{ __('Mark as sold / rented') }}">{!! Ui::icon('check') !!}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('provider.properties.reopen', $listing->id) }}" class="ac-inline">
                            @csrf
                            <button type="submit" class="ac-btn ac-ghost ac-sm">{{ __('Reopen') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('provider.properties.destroy', $listing->id) }}" class="ac-inline" onsubmit="return confirm({{ json_encode(__('Delete this listing permanently?')) }})">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ac-ic ac-ic-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">{!! Ui::icon('trash') !!}</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
