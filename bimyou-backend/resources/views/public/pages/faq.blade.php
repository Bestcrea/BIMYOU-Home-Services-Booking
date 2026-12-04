@extends('layouts.public')

@section('title', __('Frequently asked questions'))
@section('meta_description', __('Answers about booking professionals, verification, payments and safety on BIMYON.'))

@push('head')
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
@endpush

@section('content')
@php $faqCount = collect($groups)->sum(fn ($g) => count($g['items'])); @endphp
@include('public.partials.page-header', ['pageTitle' => __('Frequently asked questions'), 'pageSubtitle' => __('Quick answers about how BIMYON works today.')])
<div class="mx-auto max-w-3xl px-4 py-12">
    <div class="mb-6">
        <label for="faq-search" class="sr-only">{{ __('Search the questions') }}</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 start-4 flex items-center text-bimyon-muted" aria-hidden="true">@include('public.partials.icon', ['icon' => 'search', 'iconSize' => 'h-5 w-5'])</span>
            <input type="search" id="faq-search" autocomplete="off" maxlength="80" placeholder="{{ __('Search the questions') }}" class="field ps-12" data-faq-search>
        </div>
        <p class="mt-2 text-sm text-bimyon-muted" data-faq-count aria-live="polite">{{ __(':count questions', ['count' => $faqCount]) }}</p>
    </div>

    <nav class="mb-10 flex flex-wrap gap-2" aria-label="{{ __('FAQ sections') }}">
        @foreach ($groups as $group)
            <a href="#faq-{{ $group['id'] }}" class="rounded-full border border-bimyon-line bg-white px-4 py-2 text-sm font-medium text-imperial-blue transition hover:border-imperial-blue">{{ $group['title'] }} <span class="text-bimyon-muted">({{ count($group['items']) }})</span></a>
        @endforeach
    </nav>

    <p class="card mb-8 hidden p-6 text-center font-bold text-bimyon-ink" data-faq-empty>{{ __('No question matches your search.') }}</p>

    @foreach ($groups as $group)
        <section id="faq-{{ $group['id'] }}" class="mb-12 scroll-mt-24" data-faq-group aria-labelledby="faq-{{ $group['id'] }}-title">
            <h2 id="faq-{{ $group['id'] }}-title" class="section-title mb-4 !text-xl md:!text-2xl">{{ $group['title'] }}</h2>
            <div class="space-y-3">
                @foreach ($group['items'] as $item)
                    <div data-faq-item>
                    <details class="card group">
                        <summary class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl p-5 font-bold text-bimyon-ink">
                            <span>{{ $item['q'] }}</span>
                            <span class="shrink-0 text-xl leading-none text-bimyon-gold-text" aria-hidden="true">
                                <span class="group-open:hidden">+</span>
                                <span class="hidden group-open:inline">&minus;</span>
                            </span>
                        </summary>
                        <div class="px-5 pb-5 leading-relaxed text-bimyon-muted">
                            <p>{{ $item['a'] }}</p>
                        </div>
                    </details>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="card flex flex-col items-start gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-bimyon-ink">{{ __('Still have a question?') }}</h2>
            <p class="mt-1 text-sm text-bimyon-muted">{{ __('Reach out to our team.') }}</p>
        </div>
        <a href="{{ route('contact') }}" class="btn btn-gold shrink-0">{{ __('Contact us') }}</a>
    </div>
</div>

<script>
(function () {
    var input = document.querySelector('[data-faq-search]');
    if (!input) return;
    var items = Array.prototype.slice.call(document.querySelectorAll('[data-faq-item]'));
    var groups = Array.prototype.slice.call(document.querySelectorAll('[data-faq-group]'));
    var empty = document.querySelector('[data-faq-empty]');
    var counter = document.querySelector('[data-faq-count]');
    var label = counter ? counter.textContent : '';
    function norm(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
    var haystack = items.map(function (el) { return norm(el.textContent); });
    input.addEventListener('input', function () {
        var q = norm(input.value.trim());
        var shown = 0;
        items.forEach(function (el, i) {
            var match = q === '' || haystack[i].indexOf(q) !== -1;
            el.hidden = !match;
            if (match) shown++;
        });
        groups.forEach(function (g) { g.hidden = !g.querySelector('[data-faq-item]:not([hidden])'); });
        if (empty) empty.classList.toggle('hidden', shown !== 0);
        if (counter) counter.textContent = q === '' ? label : String(shown) + ' / ' + String(items.length);
    });
})();
</script>
@endsection
