@extends('layouts.public')

@section('title', __('Contact'))
@section('meta_description', __('Get in touch with the BIMYON team for support, partnerships, or press enquiries.'))

@push('head')
    <style>
        .ct-grid { display: grid; gap: 2rem; align-items: start; }
        @media (min-width: 960px) { .ct-grid { grid-template-columns: .9fr 1.1fr; } }
        .ct-list { display: grid; gap: 1rem; list-style: none; margin: 0; padding: 0; }
        .ct-item { display: flex; align-items: center; gap: 1rem; padding: 1.15rem 1.25rem; background: #fff; border: 1px solid #E3E8F3; border-radius: 1.25rem; box-shadow: 0 6px 20px rgba(20,40,100,.05); transition: transform .25s, box-shadow .25s, border-color .25s; color: inherit; }
        a.ct-item:hover { transform: translateY(-3px); box-shadow: 0 16px 36px rgba(20,40,100,.12); border-color: #C2A15E; }
        .ct-ico { display: inline-flex; flex: none; width: 3rem; height: 3rem; align-items: center; justify-content: center; border-radius: .95rem; background: #FBF3E3; color: #8A6A1F; }
        .ct-ico--wa { background: #E6F6EC; color: #1E8E4E; }
        .ct-label { display: block; font-size: .85rem; font-weight: 700; color: #6B7690; }
        .ct-value { display: block; margin-top: .15rem; font-size: 1.1rem; font-weight: 800; color: #0E1B3D; overflow-wrap: anywhere; }
        .ct-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.5rem; }
        .ct-map { position: relative; overflow: hidden; border-radius: 1.75rem; background: #EEF1F7; border: 1px solid #E3E8F3; box-shadow: 0 20px 50px rgba(20,40,100,.12); }
        .ct-map iframe { display: block; width: 100%; height: 26rem; border: 0; }
        @media (min-width: 960px) { .ct-map iframe { height: 34rem; } }
        .ct-pin { position: absolute; top: 1rem; inset-inline-start: 1rem; display: inline-flex; align-items: center; gap: .5rem; padding: .55rem 1rem .55rem .6rem; border-radius: 999px; background: #fff; box-shadow: 0 10px 26px rgba(20,40,100,.2); font-weight: 800; color: #0E1B3D; animation: pg-float 5s ease-in-out infinite; }
        [dir="rtl"] .ct-pin { padding: .55rem .6rem .55rem 1rem; }
        .ct-pin span { display: inline-flex; width: 2rem; height: 2rem; align-items: center; justify-content: center; border-radius: 50%; background: #021F94; color: #C2A15E; }
        .ct-maplink { display: inline-flex; align-items: center; gap: .4rem; margin-top: 1rem; font-weight: 700; color: #021F94; }
        .ct-maplink:hover { text-decoration: underline; }
        @media (prefers-reduced-motion: reduce) { .ct-pin { animation: none; } .ct-item { transition: none; } }
    </style>
@endpush

@section('content')
@php
    $email = config('bimyou.support_email');
    $phone = config('bimyou.support_phone');
    $phoneTel = $phone ? preg_replace('/[^\d+]/', '', (string) $phone) : null;
    $whatsapp = config('bimyou.support_whatsapp');
    $hours = config('bimyou.support_hours');
    $cityKey = (string) config('bimyou.support_city', 'Casablanca, Morocco');
    $mapQuery = urlencode($cityKey);
    $waLink = $whatsapp ? 'https://wa.me/'.preg_replace('/\D/', '', (string) $whatsapp) : null;
@endphp

@include('public.partials.page-hero', [
    'eyebrow' => __("We're here to help"),
    'pageTitle' => __('Contact us'),
    'pageSubtitle' => __('Have a question or need help? Reach out to our team.'),
    'heroVisual' => 'none',
])

<section class="pg-section" aria-labelledby="contact-title">
    <div class="pg-wrap">
        <div class="ct-grid">
            <div data-reveal="start">
                <h2 id="contact-title" class="pg-h2" style="margin-top: 0">{{ __('Get in touch') }}</h2>
                <p class="pg-lead">{{ __('Write to us, call us or send a WhatsApp message. We will get back to you as soon as possible.') }}</p>

                <ul class="ct-list" style="margin-top: 1.75rem">
                    @if ($email)
                        <li><a class="ct-item" href="mailto:{{ $email }}">
                            <span class="ct-ico">@include('public.partials.icon', ['icon' => 'envelope', 'iconSize' => 'h-6 w-6'])</span>
                            <span><span class="ct-label">{{ __('Email') }}</span><span class="ct-value" dir="ltr">{{ $email }}</span></span>
                        </a></li>
                    @endif
                    @if ($phone && $phoneTel)
                        <li><a class="ct-item" href="tel:{{ $phoneTel }}">
                            <span class="ct-ico">@include('public.partials.icon', ['icon' => 'phone', 'iconSize' => 'h-6 w-6'])</span>
                            <span><span class="ct-label">{{ __('Phone') }}</span><span class="ct-value" dir="ltr" style="text-align: start; display: block">{{ $phone }}</span></span>
                        </a></li>
                    @endif
                    @if ($waLink)
                        <li><a class="ct-item" href="{{ $waLink }}" target="_blank" rel="noopener">
                            <span class="ct-ico ct-ico--wa">@include('public.partials.icon', ['icon' => 'chat', 'iconSize' => 'h-6 w-6'])</span>
                            <span><span class="ct-label">WhatsApp</span><span class="ct-value" dir="ltr" style="text-align: start; display: block">{{ $phone }}</span></span>
                        </a></li>
                    @endif
                    <li><div class="ct-item">
                        <span class="ct-ico">@include('public.partials.icon', ['icon' => 'map-pin', 'iconSize' => 'h-6 w-6'])</span>
                        <span><span class="ct-label">{{ __('Location') }}</span><span class="ct-value">{{ __($cityKey) }}</span></span>
                    </div></li>
                    @if ($hours)
                        <li><div class="ct-item">
                            <span class="ct-ico">@include('public.partials.icon', ['icon' => 'clock', 'iconSize' => 'h-6 w-6'])</span>
                            <span><span class="ct-label">{{ __('Support hours') }}</span><span class="ct-value">{{ $hours }}</span></span>
                        </div></li>
                    @endif
                </ul>

                <div class="ct-actions">
                    @if ($email)
                        <a href="mailto:{{ $email }}" class="btn btn-lg btn-gold">{{ __('Send an email') }}</a>
                    @endif
                    @if ($waLink)
                        <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-lg btn-outline">{{ __('Chat on WhatsApp') }}</a>
                    @endif
                </div>
            </div>

            <div data-reveal="end">
                <div class="ct-map">
                    <iframe
                        title="{{ __('Map showing :place', ['place' => __($cityKey)]) }}"
                        src="https://www.openstreetmap.org/export/embed.html?bbox=-7.70%2C33.53%2C-7.50%2C33.64&amp;layer=mapnik&amp;marker=33.5731%2C-7.5898"
                        loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <span class="ct-pin"><span>@include('public.partials.icon', ['icon' => 'map-pin', 'iconSize' => 'h-4 w-4'])</span>{{ __($cityKey) }}</span>
                </div>
                <a class="ct-maplink" href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener">
                    {{ __('Open in Google Maps') }}
                    @include('public.partials.icon', ['icon' => 'arrow', 'iconSize' => 'h-4 w-4', 'iconFlip' => true])
                </a>
            </div>
        </div>
    </div>
</section>

<section class="pg-section" style="padding-top: 0" id="contact-form" aria-labelledby="cf-title">
    <div class="pg-wrap" data-reveal>
        <div class="card p-6 md:p-8" style="max-width: 46rem; margin-inline: auto">
            <h2 id="cf-title" class="pg-h2" style="margin-top: 0">{{ __('Send us a message') }}</h2>
            <p class="pg-lead">{{ __('Fill in the form and our team will answer by e-mail.') }}</p>
            @include('public.partials.form-errors')
            <form data-once method="POST" action="{{ route('contact.store') }}" class="space-y-4" style="margin-top: 1.5rem">
                @csrf
                <div>
                    <label for="cf-name" class="field-label">{{ __('Full name') }}</label>
                    <input type="text" name="name" id="cf-name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="120" autocomplete="name" class="field">
                </div>
                <div>
                    <label for="cf-email" class="field-label">{{ __('Email') }}</label>
                    <input type="email" name="email" id="cf-email" value="{{ old('email', auth()->user()?->email) }}" required maxlength="190" autocomplete="email" dir="ltr" class="field text-start">
                </div>
                <div>
                    <label for="cf-phone" class="field-label">{{ __('Phone') }}</label>
                    <input type="tel" name="phone" id="cf-phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel" inputmode="tel" dir="ltr" class="field text-start">
                </div>
                <div>
                    <label for="cf-subject" class="field-label">{{ __('Subject') }}</label>
                    <input type="text" name="subject" id="cf-subject" value="{{ old('subject') }}" maxlength="160" class="field">
                </div>
                <div>
                    <label for="cf-message" class="field-label">{{ __('Message') }}</label>
                    <textarea name="message" id="cf-message" rows="5" required minlength="10" maxlength="3000" class="field">{{ old('message') }}</textarea>
                </div>
                <div style="position: absolute; inset-inline-start: -9999px; width: 1px; height: 1px; overflow: hidden" aria-hidden="true">
                    <label for="cf-website">Website</label>
                    <input type="text" name="website" id="cf-website" tabindex="-1" autocomplete="off">
                </div>
                <button type="submit" class="btn btn-lg btn-gold">{{ __('Send message') }}</button>
            </form>
        </div>
    </div>
</section>

<section class="pg-section" style="padding-top: 0">
    <div class="pg-wrap" data-reveal>
        <div class="pg-cta">
            <div>
                <h2>{{ __('Need a quick answer?') }}</h2>
                <p>{{ __('Many questions are answered in our FAQ.') }}</p>
            </div>
            <div class="pg-cta-actions">
                <a href="{{ route('faq') }}" class="btn btn-lg btn-gold">{{ __('Read the FAQ') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
