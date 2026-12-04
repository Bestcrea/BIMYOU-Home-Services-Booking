@extends('layouts.account')

@section('title', __('Inquiries'))
@section('account_title', __('Inquiries'))

@section('account_content')
@php use App\Enums\PropertyInquiryStatus; use App\Support\AccountUi as Ui; @endphp
<div class="ac-head" style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1rem">
    <p class="ac-sub" style="margin: 0">{{ __('Messages and visit requests sent about your properties.') }}</p>
    <a href="{{ route('provider.properties.index') }}" class="ac-btn ac-ghost">{!! Ui::icon('building') !!}{{ __('My properties') }}</a>
</div>

@if ($inquiries->isEmpty())
    <div class="ac-card"><div class="ac-empty">{!! Ui::icon('mail') !!}{{ __('No inquiries yet. They will appear here as soon as a visitor writes to you.') }}</div></div>
@else
    <div style="display: grid; gap: 1rem">
        @foreach ($inquiries as $inquiry)
            <article class="ac-card" @if ($inquiry->status === PropertyInquiryStatus::New) style="border-color: var(--ac-gold)" @endif>
                <div class="ac-card-top" style="align-items: flex-start">
                    <div>
                        <b>{{ $inquiry->name }}</b>
                        <span class="ac-pill ac-p-info">{{ __($inquiry->type->label()) }}</span>
                        @if ($inquiry->status === PropertyInquiryStatus::New)<span class="ac-pill ac-p-bad">{{ __('New') }}</span>@endif
                        <div class="ac-muted">{{ __('About:') }} <a class="ac-more" href="{{ route('properties.show', $inquiry->property->slug) }}">{{ $inquiry->property->title }}</a></div>
                    </div>
                    <span class="ac-muted ac-nowrap" dir="ltr">{{ $inquiry->created_at->format('Y-m-d H:i') }}</span>
                </div>
                <p style="margin: 0; white-space: pre-line">{{ $inquiry->message }}</p>
                @if ($inquiry->preferred_at)
                    <p class="ac-muted" style="margin: .5rem 0 0">{{ __('Preferred visit date') }}: <bdi dir="ltr">{{ $inquiry->preferred_at->format('Y-m-d H:i') }}</bdi></p>
                @endif
                <div class="ac-tools" style="margin-top: .8rem">
                    @if ($inquiry->phone)<a class="ac-btn ac-ghost ac-sm" href="tel:{{ preg_replace('/[^0-9+]/', '', $inquiry->phone) }}" dir="ltr">{!! Ui::icon('phone') !!}{{ $inquiry->phone }}</a>@endif
                    @if ($inquiry->email)<a class="ac-btn ac-ghost ac-sm" href="mailto:{{ $inquiry->email }}" dir="ltr">{!! Ui::icon('mail') !!}{{ $inquiry->email }}</a>@endif
                    @if ($inquiry->user_id)
                        <a class="ac-btn ac-ghost ac-sm" href="{{ route('dash.chat.start', $inquiry->user_id) }}">{!! Ui::icon('chat') !!}{{ __('Message') }}</a>
                    @endif
                    @if ($inquiry->status === PropertyInquiryStatus::New)
                        <form method="POST" action="{{ route('provider.properties.inquiries.read', $inquiry->id) }}" style="margin-inline-start: auto">
                            @csrf
                            <button type="submit" class="ac-btn ac-ghost ac-sm">{!! Ui::icon('check') !!}{{ __('Mark as read') }}</button>
                        </form>
                    @endif
                </div>
                @if ($inquiry->type === \App\Enums\PropertyInquiryType::Visit)
                    @if ($inquiry->status === PropertyInquiryStatus::Accepted)
                        <p style="margin: .8rem 0 0"><span class="ac-pill ac-p-ok">{{ __('Visit accepted') }}</span>
                            @if ($inquiry->scheduled_at) <bdi dir="ltr">{{ $inquiry->scheduled_at->format('Y-m-d H:i') }}</bdi>@endif</p>
                    @elseif ($inquiry->status === PropertyInquiryStatus::Declined)
                        <p style="margin: .8rem 0 0"><span class="ac-pill ac-p-bad">{{ __('Visit declined') }}</span></p>
                    @else
                        <form method="POST" action="{{ route('provider.properties.inquiries.respond', $inquiry->id) }}" class="ac-form" style="margin-top: .8rem; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr))">
                            @csrf
                            <div class="ac-field">
                                <label for="visit-at-{{ $inquiry->id }}">{{ __('Visit date and time') }}</label>
                                <input class="ac-input" type="datetime-local" id="visit-at-{{ $inquiry->id }}" name="scheduled_at" dir="ltr" value="{{ $inquiry->preferred_at?->format('Y-m-d\TH:i') }}">
                            </div>
                            <div class="ac-field">
                                <label for="visit-note-{{ $inquiry->id }}">{{ __('Note for the client') }}</label>
                                <input class="ac-input" type="text" id="visit-note-{{ $inquiry->id }}" name="note" maxlength="500">
                            </div>
                            <div class="ac-tools" style="align-self: end">
                                <button type="submit" name="status" value="accepted" class="ac-btn ac-gold ac-sm">{!! Ui::icon('check') !!}{{ __('Accept the visit') }}</button>
                                <button type="submit" name="status" value="declined" class="ac-btn ac-ghost ac-sm">{{ __('Decline') }}</button>
                            </div>
                        </form>
                    @endif
                @endif
            </article>
        @endforeach
    </div>
    {{ $inquiries->links('account.partials.pager') }}
@endif
@endsection
