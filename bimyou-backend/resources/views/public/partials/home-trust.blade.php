@php
    $trustItems = [
        ['icon' => 'shield-check', 'title' => __('Verified identity'), 'text' => __('Professionals upload identity documents that our team reviews before a profile can be seen or booked.')],
        ['icon' => 'lock', 'title' => __('Private contact details'), 'text' => __('Phone numbers and e-mail addresses are never displayed on professional profiles or property listings.')],
        ['icon' => 'card', 'title' => __('Pay after the job'), 'text' => __('You pay in the app once the professional has marked the job as completed.')],
        ['icon' => 'chat', 'title' => __('A team to turn to'), 'text' => __('If something goes wrong, open a dispute in the app and the BIMYON team reviews it.')],
    ];
    $trustChips = [__('Private chat with photos'), __('Notifications at every step'), __('Reviews after completed jobs'), __('Arabic, French and English')];
@endphp
@once
@push('head')
    <style>
        .ts-band { position: relative; overflow: hidden; padding: 4.5rem 0; background: linear-gradient(135deg, #0E1B3D 0%, #0A2A8A 100%); color: #fff; }
        .ts-band::before, .ts-band::after { content: ""; position: absolute; border-radius: 50%; pointer-events: none; }
        .ts-band::before { width: 26rem; height: 26rem; top: -10rem; inset-inline-end: -8rem; background: radial-gradient(circle, rgba(194, 161, 94, .28), transparent 70%); }
        .ts-band::after { width: 22rem; height: 22rem; bottom: -9rem; inset-inline-start: -7rem; background: radial-gradient(circle, rgba(255, 255, 255, .10), transparent 70%); }
        .ts-inner { position: relative; z-index: 1; }
        .ts-head { max-width: 42rem; margin: 0 auto 2.75rem; text-align: center; }
        .ts-eyebrow { display: inline-block; padding: .3rem .9rem; border-radius: 999px; background: rgba(194, 161, 94, .18); color: #E8C878; font-size: .8rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
        .ts-title { margin-top: 1rem; font-size: clamp(1.7rem, 3.4vw, 2.5rem); font-weight: 800; line-height: 1.2; color: #fff; }
        .ts-lead { margin-top: .9rem; font-size: 1.05rem; line-height: 1.7; color: rgba(255, 255, 255, .78); }
        .ts-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.25rem; }
        .ts-card { position: relative; display: block; padding: 1.75rem 1.5rem; border-radius: 1.5rem; background: rgba(255, 255, 255, .07); border: 1px solid rgba(255, 255, 255, .16); backdrop-filter: blur(6px); transition: transform .3s, background .3s, border-color .3s; }
        .ts-card:hover { transform: translateY(-6px); background: rgba(255, 255, 255, .12); border-color: rgba(232, 200, 120, .6); }
        .ts-num { position: absolute; top: 1rem; inset-inline-end: 1.25rem; font-size: 2.2rem; line-height: 1; font-weight: 800; color: rgba(255, 255, 255, .13); }
        .ts-ic { display: flex; align-items: center; justify-content: center; width: 3.4rem; height: 3.4rem; border-radius: 1.1rem; background: linear-gradient(135deg, #E8C878, #C2A15E); color: #0E1B3D; box-shadow: 0 10px 22px rgba(194, 161, 94, .35); }
        .ts-ic svg { width: 1.7rem; height: 1.7rem; }
        .ts-card h3 { margin-top: 1.25rem; font-size: 1.15rem; font-weight: 800; line-height: 1.3; color: #fff; }
        .ts-card p { margin-top: .6rem; font-size: .95rem; line-height: 1.7; color: rgba(255, 255, 255, .76); }
        .ts-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: .65rem; margin: 2.25rem 0 0; padding: 0; list-style: none; }
        .ts-chip { display: inline-flex; align-items: center; gap: .5rem; padding: .55rem 1.1rem; border-radius: 999px; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .18); font-size: .9rem; font-weight: 700; color: #fff; }
        .ts-chip svg { flex: none; width: 1.1rem; height: 1.1rem; color: #7FE0A5; }
        .ts-cta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.25rem 2rem; margin-top: 2.5rem; padding: 1.5rem 1.75rem; border-radius: 1.75rem; background: #fff; color: #0E1B3D; box-shadow: 0 24px 50px rgba(0, 0, 0, .25); }
        .ts-cta-copy { flex: 1 1 18rem; min-width: 0; }
        .ts-cta-title { font-size: 1.2rem; font-weight: 800; line-height: 1.3; color: #0E1B3D; }
        .ts-cta-text { margin-top: .3rem; font-size: .95rem; line-height: 1.6; color: #5A6682; }
        .ts-btn { display: inline-flex; flex: none; align-items: center; justify-content: center; gap: .55rem; padding: .95rem 1.6rem; border-radius: 999px; background: linear-gradient(135deg, #E8C878, #C2A15E); color: #0E1B3D; font-size: 1rem; font-weight: 800; line-height: 1; box-shadow: 0 10px 22px rgba(194, 161, 94, .4); transition: transform .2s, box-shadow .2s; }
        .ts-btn:hover { transform: translateY(-2px); box-shadow: 0 14px 28px rgba(194, 161, 94, .5); }
        .ts-btn:focus-visible { outline: 3px solid #0E1B3D; outline-offset: 3px; }
        .ts-btn svg { width: 1.1rem; height: 1.1rem; }
        @media (max-width: 1080px) { .ts-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 600px) { .ts-band { padding: 3.25rem 0; } .ts-grid { grid-template-columns: minmax(0, 1fr); } .ts-cta { padding: 1.25rem; } .ts-btn { width: 100%; } }
        @media (prefers-reduced-motion: reduce) { .ts-card, .ts-btn { transition: none; } .ts-card:hover, .ts-btn:hover { transform: none; } }
    </style>
@endpush
@endonce
<section class="ts-band" aria-labelledby="trust-title">
    <div class="pg-wrap ts-inner">
        <div class="ts-head" data-reveal>
            <span class="ts-eyebrow">{{ __('Trust and safety') }}</span>
            <h2 id="trust-title" class="ts-title">{{ __('Your safety is built in') }}</h2>
            <p class="ts-lead">{{ __('From the first profile you open to the final payment, every step is designed to keep you in control.') }}</p>
        </div>
        <div class="ts-grid">
            @foreach ($trustItems as $item)
                <article class="ts-card" data-reveal style="--rd: {{ $loop->index * 80 }}ms">
                    <span class="ts-num" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <span class="ts-ic">@include('public.partials.icon', ['icon' => $item['icon'], 'iconSize' => 'h-6 w-6'])</span>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['text'] }}</p>
                </article>
            @endforeach
        </div>
        <ul class="ts-chips" data-reveal>
            @foreach ($trustChips as $chip)
                <li class="ts-chip">@include('public.partials.icon', ['icon' => 'check-circle', 'iconSize' => 'h-4 w-4']){{ $chip }}</li>
            @endforeach
        </ul>
        <div class="ts-cta" data-reveal>
            <div class="ts-cta-copy">
                <p class="ts-cta-title">{{ __('How payments and disputes work') }}</p>
                <p class="ts-cta-text">{{ __('You pay only after the job is done, and the BIMYON team steps in if anything goes wrong.') }}</p>
            </div>
            <a href="{{ route('faq') }}#faq-payments" class="ts-btn">
                {{ __('Read the answers') }}
                @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-4 w-4', 'iconFlip' => true])
            </a>
        </div>
    </div>
</section>
