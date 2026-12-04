@if ($properties->isNotEmpty())
<section class="pg-section pg-section--soft" aria-labelledby="home-properties-title">
    <div class="pg-wrap">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4" data-reveal>
            <div>
                <span class="pg-eyebrow">{{ __('Real estate') }}</span>
                <h2 id="home-properties-title" class="pg-h2">{{ __('Latest properties and land') }}</h2>
            </div>
            <a href="{{ route('properties.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-bold text-imperial-blue hover:underline">
                {{ __('See all listings') }}
                @include('public.partials.icon', ['icon' => 'chevron', 'iconSize' => 'h-4 w-4', 'iconFlip' => true])
            </a>
        </div>
        <div class="pr-grid">
            @foreach ($properties as $listing)
                <div data-reveal style="--rd: {{ $loop->index * 70 }}ms">
                    @include('public.partials.property-card', ['listing' => $listing])
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
