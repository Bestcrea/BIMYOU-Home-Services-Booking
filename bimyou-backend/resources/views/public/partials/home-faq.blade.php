@if (! empty($faqItems))
<section class="pg-section pg-section--soft" aria-labelledby="home-faq-title">
    <div class="pg-wrap" style="max-width: 52rem">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('FAQ') }}</span>
            <h2 id="home-faq-title" class="pg-h2">{{ __('Frequently asked questions') }}</h2>
            <p class="pg-lead">{{ __('Quick answers about how BIMYON works today.') }}</p>
        </div>
        <div data-reveal>
            @foreach ($faqItems as $item)
                <details class="faq-item card">
                    <summary>
                        <span>{{ $item['q'] }}</span>
                        @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-5 w-5'])
                    </summary>
                    <div class="faq-body"><p>{{ $item['a'] }}</p></div>
                </details>
            @endforeach
        </div>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3" data-reveal>
            <a href="{{ route('faq') }}" class="btn btn-gold">{{ __('See all :count questions', ['count' => $faqTotal]) }}</a>
            <a href="{{ route('contact') }}" class="btn btn-outline">{{ __('Contact us') }}</a>
        </div>
    </div>
</section>
@endif
