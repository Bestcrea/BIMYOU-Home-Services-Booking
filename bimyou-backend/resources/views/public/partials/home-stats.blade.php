@if (! empty($stats))
<section class="pg-section pg-section--soft" aria-labelledby="stats-title">
    <div class="pg-wrap">
        <div class="pg-head" data-reveal>
            <span class="pg-eyebrow">{{ __('BIMYON in numbers') }}</span>
            <h2 id="stats-title" class="pg-h2">{{ __('A growing marketplace across Morocco') }}</h2>
            <p class="pg-lead">{{ __('Live figures from the platform.') }}</p>
        </div>
        <div class="pg-stats">
            @foreach ($stats as $stat)
                <div class="pg-stat" data-reveal="zoom" style="--rd: {{ $loop->index * 80 }}ms">
                    <strong dir="ltr">{{ number_format($stat['value']) }}</strong>
                    <span>{{ $stat['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
