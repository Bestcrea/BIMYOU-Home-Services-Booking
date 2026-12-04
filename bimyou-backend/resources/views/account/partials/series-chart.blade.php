@php
    use App\Support\Money;
    $points = collect($series);
    $maxValue = max(1, (int) $points->max('value'));
    $total = (int) $points->sum('value');
    $money = $money ?? false;
    // A long range has many bars: only label every n-th one so the axis stays readable.
    $step = max(1, (int) ceil($points->count() / 12));
@endphp
<div class="ac-card">
    <div class="ac-card-top"><h2>{{ $title }}</h2><span class="ac-muted" dir="ltr">{{ $money ? Money::format($total) : $total }}</span></div>
    @if ($total === 0)
        <div class="ac-empty">{{ __('Nothing to show for this period.') }}</div>
    @else
        <div class="ac-bars" role="img" aria-label="{{ $title }}">
            @foreach ($points as $i => $point)
                <div class="ac-bar" title="{{ $point['label'] }} — {{ $money ? Money::format((int) $point['value']) : $point['value'] }}">
                    <i style="height: {{ max(3, (int) round($point['value'] / $maxValue * 100)) }}%"></i>
                    <span>{{ $i % $step === 0 ? $point['label'] : '' }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
