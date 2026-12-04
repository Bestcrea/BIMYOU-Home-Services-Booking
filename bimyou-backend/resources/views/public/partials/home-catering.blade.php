@if ($catering !== null && $catering->children->isNotEmpty())
@php
    $cateringIcons = [
        'catering-catering' => 'utensils',
        'catering-home-chef' => 'chef',
        'catering-pastry-desserts' => 'cake',
        'catering-event-meals' => 'star',
    ];
@endphp
@push('head')
    <style>
        .ca { background: linear-gradient(135deg, #FBF3E3 0%, #F1F4FC 100%); }
        .ca-grid { display: grid; gap: 2.5rem; align-items: center; }
        @media (min-width: 900px) { .ca-grid { grid-template-columns: 1.1fr .9fr; gap: 4rem; } }
        .ca-items { display: grid; gap: 1rem; margin-top: 2rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr)); }
        .ca-item { display: flex; align-items: center; gap: .9rem; padding: 1rem 1.1rem; background: #fff; border: 1px solid #E8DFC9; border-radius: 1.25rem; font-weight: 800; color: #0E1B3D; transition: transform .25s, border-color .25s, box-shadow .25s; }
        .ca-item:hover { transform: translateY(-3px); border-color: #C2A15E; box-shadow: 0 12px 28px rgba(20,40,100,.1); }
        .ca-item .pg-icon { width: 2.75rem; height: 2.75rem; flex: none; }
        .ca-visual { position: relative; display: flex; align-items: center; justify-content: center; min-height: 18rem; border-radius: 2rem; background: #fff; border: 1px solid #E8DFC9; box-shadow: 0 20px 50px rgba(20,40,100,.1); overflow: hidden; }
        .ca-visual::before { content: ""; position: absolute; width: 16rem; height: 16rem; border-radius: 50%; background: radial-gradient(circle at 30% 30%, #F4E6C4, #FBF3E3 70%); animation: pg-float 8s ease-in-out infinite; }
        .ca-visual .ca-big { position: relative; color: #8A6A1F; }
        .ca-tag { position: absolute; padding: .45rem .9rem; border-radius: 999px; background: #fff; border: 1px solid #E8ECF5; box-shadow: 0 10px 24px rgba(20,40,100,.12); font-size: .85rem; font-weight: 700; color: #0E1B3D; white-space: nowrap; animation: pg-float 6s ease-in-out infinite; }
        .ca-tag--a { top: 12%; inset-inline-start: 8%; }
        .ca-tag--b { top: 46%; inset-inline-end: 6%; animation-delay: -2s; }
        .ca-tag--c { bottom: 12%; inset-inline-start: 14%; animation-delay: -4s; }
        @media (prefers-reduced-motion: reduce) { .ca-item { transition: none; } .ca-visual::before, .ca-tag { animation: none; } }
    </style>
@endpush
<section class="pg-section ca" aria-labelledby="catering-title">
    <div class="pg-wrap">
        <div class="ca-grid">
            <div data-reveal="start">
                <span class="pg-eyebrow">{{ __('Food services') }}</span>
                <h2 id="catering-title" class="pg-h2">{{ __('Catering and restaurant services') }}</h2>
                <p class="pg-lead">{{ __('Book a caterer, a home chef or a pastry maker for your family meals and events.') }}</p>
                <div class="ca-items">
                    @foreach ($catering->children as $child)
                        <a href="{{ route('services.show', $child->slug) }}" class="ca-item">
                            <span class="pg-icon">@include('public.partials.icon', ['icon' => $cateringIcons[$child->slug] ?? 'utensils', 'iconSize' => 'h-5 w-5'])</span>
                            <span>{{ __($child->name) }}</span>
                        </a>
                    @endforeach
                </div>
                <a href="{{ route('services.show', $catering->slug) }}" class="btn btn-lg btn-gold mt-8">{{ __('Browse catering pros') }}</a>
            </div>
            <div class="ca-visual" data-reveal="end" aria-hidden="true">
                <span class="ca-big">@include('public.partials.icon', ['icon' => 'utensils', 'iconSize' => 'h-24 w-24'])</span>
                <span class="ca-tag ca-tag--a">{{ __('Family meals') }}</span>
                <span class="ca-tag ca-tag--b">{{ __('Weddings and parties') }}</span>
                <span class="ca-tag ca-tag--c">{{ __('Corporate events') }}</span>
            </div>
        </div>
    </div>
</section>
@endif
