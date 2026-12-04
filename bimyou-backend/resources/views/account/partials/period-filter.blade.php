@php
    $key = $range->key;
    $tabs = ['today' => __('Today'), 'month' => __('This month'), 'year' => __('This year'), 'custom' => __('Custom')];
@endphp
<form method="GET" action="{{ url()->current() }}" class="ac-tools" style="margin-bottom: 1rem; align-items: flex-end" aria-label="{{ __('Period') }}">
    @foreach (['today', 'month', 'year'] as $p)
        <button type="submit" name="period" value="{{ $p }}" class="ac-btn {{ $key === $p ? 'ac-gold' : 'ac-ghost' }} ac-sm" @if ($key === $p) aria-pressed="true" @endif>{{ $tabs[$p] }}</button>
    @endforeach
    <span class="ac-field" style="gap: .15rem">
        <label for="period-from" class="ac-muted" style="font-weight: 600">{{ __('From') }}</label>
        <input type="date" id="period-from" name="from" class="ac-input" style="min-height: 2.3rem; height: 2.3rem" value="{{ $key === 'custom' ? $range->from->format('Y-m-d') : '' }}" dir="ltr">
    </span>
    <span class="ac-field" style="gap: .15rem">
        <label for="period-to" class="ac-muted" style="font-weight: 600">{{ __('To') }}</label>
        <input type="date" id="period-to" name="to" class="ac-input" style="min-height: 2.3rem; height: 2.3rem" value="{{ $key === 'custom' ? $range->to->format('Y-m-d') : '' }}" dir="ltr">
    </span>
    <button type="submit" name="period" value="custom" class="ac-btn {{ $key === 'custom' ? 'ac-gold' : 'ac-ghost' }} ac-sm">{{ __('Apply') }}</button>
</form>
@error('to') <p class="field-error" style="margin: 0 0 1rem; color: var(--ac-bad, #b91c1c)">{{ __($message) }}</p> @enderror
@error('from') <p class="field-error" style="margin: 0 0 1rem; color: var(--ac-bad, #b91c1c)">{{ __($message) }}</p> @enderror
