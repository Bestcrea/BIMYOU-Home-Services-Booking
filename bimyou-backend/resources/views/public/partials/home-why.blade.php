@php
    $whyItems = [
        ['icon' => 'shield-check', 'title' => __('Identity-checked profiles'), 'text' => __('Documents are reviewed by our team before a profile goes public.')],
        ['icon' => 'lock', 'title' => __('Protected payments'), 'text' => __('You pay in the app once the job is complete.')],
        ['icon' => 'tag', 'title' => __('Clear prices'), 'text' => __('See the price type before you book: hourly, fixed or on quote.')],
        ['icon' => 'chat', 'title' => __('Your language'), 'text' => __('Arabic, French and English on the website and in the apps.')],
        ['icon' => 'phone', 'title' => __('Support you can reach'), 'text' => __('Questions? Call us or write to us on WhatsApp.')],
        ['icon' => 'building', 'title' => __('Services, artisans and property'), 'text' => __('One account for home services and property listings.')],
    ];
@endphp
@once
@push('head')
    <style>
        .wy-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.25rem; }
        @media (max-width: 900px) { .wy-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 560px) { .wy-grid { grid-template-columns: minmax(0, 1fr); } }
    </style>
@endpush
@endonce
<section class="pg-section" aria-labelledby="why-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('Why choose us') }}</span>
            <h2 id="why-title" class="pg-h2">{{ __('Why choose BIMYON?') }}</h2>
            <p class="pg-lead">{{ __('One place for verified professionals and property listings, built for Morocco.') }}</p>
        </div>
        <div class="wy-grid">
            @foreach ($whyItems as $item)
                <article class="pg-card" data-reveal style="--rd: {{ $loop->index * 80 }}ms">
                    <span class="pg-icon">@include('public.partials.icon', ['icon' => $item['icon'], 'iconSize' => 'h-6 w-6'])</span>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['text'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
