@if ($plans->isNotEmpty())
@push('head')
    <style>
        .pl-card { position: relative; display: flex; flex-direction: column; height: 100%; padding: 2rem 1.75rem; background: #fff; border: 1px solid #E3E8F3; border-radius: 1.75rem; box-shadow: 0 6px 20px rgba(20,40,100,.05); transition: transform .25s, box-shadow .25s, border-color .25s; }
        .pl-card:hover { transform: translateY(-4px); box-shadow: 0 18px 40px rgba(20,40,100,.12); }
        .pl-card.is-featured { border-color: #C2A15E; box-shadow: 0 18px 44px rgba(194,161,94,.22); }
        .pl-badge { position: absolute; top: -.85rem; inset-inline-start: 1.75rem; padding: .3rem .9rem; border-radius: 999px; background: #C2A15E; color: #0E1B3D; font-size: .8rem; font-weight: 800; }
        .pl-name { font-size: 1.25rem; font-weight: 800; color: #0E1B3D; }
        .pl-desc { margin-top: .4rem; min-height: 3rem; color: #6B7690; line-height: 1.6; }
        .pl-price { margin-top: 1.25rem; font-size: 2rem; line-height: 1.15; font-weight: 800; color: #021F94; }
        .pl-period { margin-top: .25rem; font-size: .9rem; color: #6B7690; }
        .pl-features { flex: 1 1 auto; margin: 1.5rem 0; padding: 0; list-style: none; }
        .pl-features li { display: flex; align-items: flex-start; gap: .6rem; padding: .35rem 0; color: #0E1B3D; line-height: 1.5; }
        .pl-features svg { flex: none; margin-top: .15rem; color: #1E8E4E; }
        @media (prefers-reduced-motion: reduce) { .pl-card { transition: none; } }
    </style>
@endpush
<section class="pg-section" aria-labelledby="plans-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('Our plans') }}</span>
            <h2 id="plans-title" class="pg-h2">{{ __('Simple plans for everyone') }}</h2>
            <p class="pg-lead">{{ __('Join for free and pay only when you work. Contact us for business needs.') }}</p>
        </div>
        <div class="pg-grid pg-grid--3" style="align-items: stretch">
            @foreach ($plans as $plan)
                @php
                    [$ctaHref, $ctaLabel] = match ($plan->audience) {
                        \App\Enums\PlanAudience::Client => [route('register.client'), __('Create an account')],
                        \App\Enums\PlanAudience::Professional => [route('register.tradesperson'), __('Register as pro')],
                        default => [route('contact'), __('Contact us')],
                    };
                @endphp
                <article class="pl-card {{ $plan->is_featured ? 'is-featured' : '' }}" data-reveal style="--rd: {{ $loop->index * 100 }}ms">
                    @if ($plan->is_featured)
                        <span class="pl-badge">{{ __('Most popular') }}</span>
                    @endif
                    <h3 class="pl-name">{{ __($plan->name) }}</h3>
                    @if ($plan->description)
                        <p class="pl-desc">{{ __($plan->description) }}</p>
                    @endif
                    <p class="pl-price">{{ $plan->priceLabel() }}</p>
                    @if ($plan->periodLabel())
                        <p class="pl-period">{{ $plan->periodLabel() }}</p>
                    @endif
                    <ul class="pl-features">
                        @foreach ($plan->featureList() as $feature)
                            <li>@include('public.partials.icon', ['icon' => 'check-circle', 'iconSize' => 'h-5 w-5']) <span>{{ __($feature) }}</span></li>
                        @endforeach
                    </ul>
                    <a href="{{ $ctaHref }}" class="btn btn-lg {{ $plan->is_featured ? 'btn-gold' : 'btn-outline' }} w-full">{{ $ctaLabel }}</a>
                </article>
            @endforeach
        </div>
        <p class="mt-8 text-center" data-reveal>
            <a href="{{ route('pricing') }}" class="inline-flex items-center gap-1 text-sm font-bold text-imperial-blue hover:underline">
                {{ __('See full pricing') }}
                @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-4 w-4', 'iconFlip' => true])
            </a>
        </p>
    </div>
</section>
@endif
