@php
    use App\Support\ChartSvg;
    use App\Support\Money;

    $periods = ['7d' => __('7 days'), '30d' => __('30 days'), '90d' => __('90 days'), '12m' => __('12 months')];

    $delta = function (int|float $now, int|float $before): array {
        if ($before <= 0) {
            return $now > 0 ? ['+100%', 'ap-up'] : ['0%', 'ap-flat'];
        }
        $pct = (int) round((($now - $before) / $before) * 100);

        return [($pct > 0 ? '+' : '').$pct.'%', $pct > 0 ? 'ap-up' : ($pct < 0 ? 'ap-down' : 'ap-flat')];
    };

    $icon = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';

    $revenueLine = ChartSvg::line($data['revenue'], 600, 200);
    $signupBars = ChartSvg::bars([$data['clients'], $data['pros']], 600, 200);
    $bookingLine = ChartSvg::line($data['bookings'], 200, 40, 4, 4);
    $signupLine = ChartSvg::line(array_map(fn ($c, $p) => $c + $p, $data['clients'], $data['pros']), 200, 40, 4, 4);
    $revenueSpark = ChartSvg::line($data['revenue'], 200, 40, 4, 4);

    $statusMeta = [
        'pending' => [__('Pending'), '#F5A524'],
        'accepted' => [__('Accepted'), '#3B82F6'],
        'in_progress' => [__('In progress'), '#8B5CF6'],
        'completed' => [__('Completed'), '#17A34A'],
        'cancelled' => [__('Cancelled'), '#94A3B8'],
        'disputed' => [__('Disputed'), '#EF4444'],
    ];
    $donut = ChartSvg::donut($data['status'], 60);
    $statusTotal = array_sum($data['status']);
    $maxCategory = max(1, collect($data['categories'])->max('count') ?? 1);

    $axis = function (array $labels): array {
        $n = count($labels);
        if ($n <= 6) {
            return $labels;
        }
        $picked = [];
        foreach ([0, 0.2, 0.4, 0.6, 0.8, 1] as $f) {
            $picked[] = $labels[(int) round($f * ($n - 1))];
        }

        return $picked;
    };

    $revenueDelta = $delta($data['totals']['revenue'], $data['previous']['revenue']);
    $signupDelta = $delta($data['totals']['signups'], $data['previous']['signups']);
    $bookingDelta = $delta($data['totals']['bookings'], $data['previous']['bookings']);
    $completedDelta = $delta($data['totals']['completed'], $data['previous']['completed']);

    $newMessages = \App\Models\ContactMessage::query()->where('status', \App\Enums\ContactMessageStatus::New->value)->count();
@endphp
<div class="ap">
    <div class="ap-head">
        <div>
            <h2 class="ap-h">{{ __('Overview') }}</h2>
            <p class="ap-sub">{{ __('Activity over the selected period compared with the previous one.') }}</p>
        </div>
        <div class="ap-tools">
            @php
                $periodLabel = $period === 'custom'
                    ? \Illuminate\Support\Carbon::parse($from)->format('d/m/Y').' – '.\Illuminate\Support\Carbon::parse($to)->format('d/m/Y')
                    : $periods[$period];
            @endphp
            <div class="ap-filterbox" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                <button type="button" class="ap-btn ap-ghost" @click="open = ! open" :aria-expanded="open ? 'true' : 'false'" aria-haspopup="true">
                    {!! $icon('M4 5h16M7 12h10M10 19h4') !!}{{ __('Filters') }}
                    <span class="ap-filter-now">{{ $periodLabel }}</span>
                    @if ($activeFilters > 0)<span class="ap-filter-badge">{{ $activeFilters }}</span>@endif
                </button>
                <div class="ap-filterpop" x-show="open" x-cloak style="display: none" role="dialog" aria-label="{{ __('Filters') }}">
                    <div class="ap-field">
                        <label>{{ __('Period') }}</label>
                        <div class="ap-chips" role="group" aria-label="{{ __('Period') }}">
                            @foreach ($periods as $key => $label)
                                <button type="button" wire:click="setPeriod('{{ $key }}')" class="ap-chip {{ $period === $key ? 'is-on' : '' }}" aria-pressed="{{ $period === $key ? 'true' : 'false' }}">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="ap-field">
                        <label>{{ __('Custom range') }}</label>
                        <div class="ap-range">
                            <input type="date" wire:model.live="from" max="{{ $today }}" class="ap-input" aria-label="{{ __('From') }}">
                            <span aria-hidden="true">→</span>
                            <input type="date" wire:model.live="to" max="{{ $today }}" class="ap-input" aria-label="{{ __('To') }}">
                        </div>
                        <span class="ap-hint">{{ __('Up to one year. Fill in both dates.') }}</span>
                    </div>
                    <div class="ap-field">
                        <label for="f-cat">{{ __('Category') }}</label>
                        <select id="f-cat" wire:model.live="category" class="ap-select">
                            <option value="">{{ __('All categories') }}</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ __($cat->name) }}</option>
                            @endforeach
                        </select>
                        <span class="ap-hint">{{ __('Applies to revenue and bookings.') }}</span>
                    </div>
                    <div class="ap-filterpop-foot">
                        <button type="button" wire:click="resetFilters" class="ap-btn ap-ghost ap-sm">{{ __('Reset') }}</button>
                        <button type="button" class="ap-btn ap-primary ap-sm" @click="open = false">{{ __('Done') }}</button>
                    </div>
                </div>
            </div>
            <button type="button" wire:click="exportCsv" class="ap-btn ap-ghost">
                {!! $icon('M12 4v11m0 0 4-4m-4 4-4-4M5 19h14') !!}{{ __('Export CSV') }}
            </button>
        </div>
    </div>

    <div class="ap-grid ap-g4">
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('Revenue') }}</span><span class="ap-kpi-ic">{!! $icon('M4 7.5A2.5 2.5 0 0 1 6.5 5H19v3M4 7.5V18a2 2 0 0 0 2 2h13.5v-4M4 7.5h15.5V16M16.5 13.5h.01') !!}</span></div>
            <div class="ap-kpi-val">{{ Money::format($data['totals']['revenue']) }}</div>
            <div class="ap-kpi-foot"><span class="ap-delta {{ $revenueDelta[1] }}">{{ $revenueDelta[0] }}</span>{{ __('vs previous period') }}</div>
            <svg class="ap-spark" viewBox="0 0 200 40" preserveAspectRatio="none" aria-hidden="true"><path class="ap-area" d="{{ $revenueSpark['area'] }}"/><path class="ap-line" d="{{ $revenueSpark['line'] }}"/></svg>
        </div>
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('New users') }}</span><span class="ap-kpi-ic">{!! $icon('M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm-6 9a6 6 0 0 1 12 0M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.3a6 6 0 0 1 3 5.7') !!}</span></div>
            <div class="ap-kpi-val">{{ number_format($data['totals']['signups']) }}</div>
            <div class="ap-kpi-foot"><span class="ap-delta {{ $signupDelta[1] }}">{{ $signupDelta[0] }}</span>{{ __('vs previous period') }}</div>
            <svg class="ap-spark" viewBox="0 0 200 40" preserveAspectRatio="none" aria-hidden="true"><path class="ap-area" d="{{ $signupLine['area'] }}"/><path class="ap-line" d="{{ $signupLine['line'] }}"/></svg>
        </div>
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('Bookings') }}</span><span class="ap-kpi-ic">{!! $icon('M4 6.5h16V20H4zM4 10.5h16M8 3.5v4M16 3.5v4') !!}</span></div>
            <div class="ap-kpi-val">{{ number_format($data['totals']['bookings']) }}</div>
            <div class="ap-kpi-foot"><span class="ap-delta {{ $bookingDelta[1] }}">{{ $bookingDelta[0] }}</span>{{ __('vs previous period') }}</div>
            <svg class="ap-spark" viewBox="0 0 200 40" preserveAspectRatio="none" aria-hidden="true"><path class="ap-area" d="{{ $bookingLine['area'] }}"/><path class="ap-line" d="{{ $bookingLine['line'] }}"/></svg>
        </div>
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('Completed jobs') }}</span><span class="ap-kpi-ic">{!! $icon('M5 12.5l4.5 4.5L19 7.5') !!}</span></div>
            <div class="ap-kpi-val">{{ number_format($data['totals']['completed']) }}</div>
            <div class="ap-kpi-foot"><span class="ap-delta {{ $completedDelta[1] }}">{{ $completedDelta[0] }}</span>{{ __('vs previous period') }}</div>
        </div>
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('Active bookings') }}</span><span class="ap-kpi-ic">{!! $icon('M12 8v4l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z') !!}</span></div>
            <div class="ap-kpi-val">{{ number_format($kpis['active_bookings']) }}</div>
            <div class="ap-kpi-foot">{{ __('Pending, accepted or in progress') }}</div>
        </div>
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('Users') }}</span><span class="ap-kpi-ic">{!! $icon('M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 8a8 8 0 0 1 16 0') !!}</span></div>
            <div class="ap-kpi-val">{{ number_format($data['users']['total']) }}</div>
            <div class="ap-kpi-foot">{{ number_format($data['users']['clients']) }} {{ __('clients') }} · {{ number_format($data['users']['pros']) }} {{ __('professionals') }}</div>
        </div>
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('Properties awaiting review') }}</span><span class="ap-kpi-ic">{!! $icon('M5 20V5l7-2 7 2v15M3 20h18M9 9h.01M15 9h.01M9 13h.01M15 13h.01') !!}</span></div>
            <div class="ap-kpi-val">{{ number_format($kpis['pending_properties']) }}</div>
            <div class="ap-kpi-foot">{{ number_format($kpis['published_properties']) }} {{ __('published') }}</div>
        </div>
        <div class="ap-card ap-kpi">
            <div class="ap-kpi-top"><span class="ap-kpi-label">{{ __('Pending verifications') }}</span><span class="ap-kpi-ic">{!! $icon('M12 3 5 6v5.5c0 4.2 2.9 7.7 7 9.5 4.1-1.8 7-5.3 7-9.5V6l-7-3Zm-3 8.5 2.2 2.2L15 9.8') !!}</span></div>
            <div class="ap-kpi-val">{{ number_format($kpis['pending_verifications']) }}</div>
            <div class="ap-kpi-foot">{{ __('Professionals waiting for review') }}</div>
        </div>
    </div>

    <div class="ap-grid ap-g21">
        <div class="ap-card">
            <h3>{{ __('Revenue') }}</h3>
            <p class="ap-sub">{{ __('Captured payments') }} · {{ __('peak') }} {{ Money::format((int) $revenueLine['max']) }}</p>
            <svg class="ap-chart" viewBox="0 0 600 200" preserveAspectRatio="none" role="img" aria-label="{{ __('Revenue') }}">
                @foreach ([0.25, 0.5, 0.75, 1] as $f)
                    <line class="ap-gridline" x1="0" x2="600" y1="{{ 14 + (1 - $f) * 176 }}" y2="{{ 14 + (1 - $f) * 176 }}"/>
                @endforeach
                <path class="ap-area" d="{{ $revenueLine['area'] }}"/>
                <path class="ap-line" d="{{ $revenueLine['line'] }}"/>
            </svg>
            <div class="ap-axis" dir="ltr">@foreach ($axis($data['labels']) as $l)<span>{{ $l }}</span>@endforeach</div>
        </div>
        <div class="ap-card">
            <h3>{{ __('Bookings by status') }}</h3>
            <p class="ap-sub">{{ __('Created in the selected period') }}</p>
            @if ($statusTotal === 0)
                <div class="ap-empty">{{ __('No bookings in this period.') }}</div>
            @else
                <div class="ap-donut-wrap">
                    <svg class="ap-donut" viewBox="-80 -80 160 160" role="img" aria-label="{{ __('Bookings by status') }}">
                        <circle class="ap-donut-track" r="60"/>
                        @foreach ($donut as $seg)
                            <circle r="60" stroke="{{ $statusMeta[$seg['key']][1] ?? '#94A3B8' }}" stroke-dasharray="{{ $seg['dash'] }} {{ $seg['gap'] }}" stroke-dashoffset="{{ $seg['offset'] }}"><title>{{ $statusMeta[$seg['key']][0] ?? $seg['key'] }}: {{ $seg['value'] }}</title></circle>
                        @endforeach
                        <text class="ap-donut-num" y="-4">{{ number_format($statusTotal) }}</text>
                        <text class="ap-donut-lbl" y="16">{{ __('Bookings') }}</text>
                    </svg>
                    <div class="ap-keylist">
                        @foreach ($statusMeta as $key => [$label, $color])
                            <span><i style="background: {{ $color }}"></i>{{ $label }}<b>{{ $data['status'][$key] ?? 0 }}</b></span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="ap-grid ap-g21">
        <div class="ap-card">
            <h3>{{ __('New users') }}</h3>
            <p class="ap-sub">{{ __('Clients and professionals who signed up') }}</p>
            <svg class="ap-chart" viewBox="0 0 600 200" preserveAspectRatio="none" role="img" aria-label="{{ __('New users') }}">
                @foreach ([0.25, 0.5, 0.75, 1] as $f)
                    <line class="ap-gridline" x1="0" x2="600" y1="{{ 14 + (1 - $f) * 176 }}" y2="{{ 14 + (1 - $f) * 176 }}"/>
                @endforeach
                @foreach ($signupBars['bars'] as $stack)
                    @foreach ($stack as $s => $rect)
                        @if ($rect['h'] > 0)<rect class="{{ $s === 0 ? 'ap-bar-a' : 'ap-bar-b' }}" x="{{ $rect['x'] }}" y="{{ $rect['y'] }}" width="{{ $rect['w'] }}" height="{{ $rect['h'] }}" rx="2"/>@endif
                    @endforeach
                @endforeach
            </svg>
            <div class="ap-axis" dir="ltr">@foreach ($axis($data['labels']) as $l)<span>{{ $l }}</span>@endforeach</div>
            <div class="ap-legend"><span><i style="background: var(--ad-accent)"></i>{{ __('Clients') }}: {{ array_sum($data['clients']) }}</span><span><i style="background: var(--ad-gold)"></i>{{ __('Professionals') }}: {{ array_sum($data['pros']) }}</span></div>
        </div>
        <div class="ap-card">
            <h3>{{ __('Top categories') }}</h3>
            <p class="ap-sub">{{ __('By number of bookings') }}</p>
            @forelse ($data['categories'] as $cat)
                @if ($loop->first)<div class="ap-hbar">@endif
                <div class="ap-hbar-row">
                    <div><span>{{ __($cat['name']) }}</span><span>{{ $cat['count'] }}</span></div>
                    <div class="ap-hbar-track"><div class="ap-hbar-fill" style="width: {{ round($cat['count'] / $maxCategory * 100) }}%"></div></div>
                </div>
                @if ($loop->last)</div>@endif
            @empty
                <div class="ap-empty">{{ __('No bookings in this period.') }}</div>
            @endforelse
        </div>
    </div>

    <div class="ap-grid ap-g3">
        <div class="ap-card">
            <h3>{{ __('To do') }}</h3>
            <p class="ap-sub">{{ __('Items waiting for your review') }}</p>
            <div class="ap-todo">
                <a href="{{ route('admin.verification') }}"><span>{{ __('Verification Queue') }}</span><span class="ap-count {{ $kpis['pending_verifications'] === 0 ? 'is-zero' : '' }}">{{ $kpis['pending_verifications'] }}</span></a>
                <a href="{{ route('admin.properties') }}"><span>{{ __('Properties awaiting review') }}</span><span class="ap-count {{ $kpis['pending_properties'] === 0 ? 'is-zero' : '' }}">{{ $kpis['pending_properties'] }}</span></a>
                <a href="{{ route('admin.messages') }}"><span>{{ __('New messages') }}</span><span class="ap-count {{ $newMessages === 0 ? 'is-zero' : '' }}">{{ $newMessages }}</span></a>
                <a href="{{ route('admin.users') }}"><span>{{ __('Users') }}</span><span class="ap-count is-zero">{{ $data['users']['total'] }}</span></a>
            </div>
        </div>
        <div class="ap-card">
            <h3>{{ __('Recent bookings') }}</h3>
            <p class="ap-sub">{{ __('Latest requests') }}</p>
            @forelse ($recent['bookings'] as $booking)
                <div style="display:flex;justify-content:space-between;gap:.6rem;padding:.5rem 0;border-top:1px solid var(--ad-border);font-size:.85rem">
                    <span><a href="{{ route('admin.bookings.show', $booking) }}" style="color:var(--ad-accent);font-weight:700;text-decoration:none">#{{ $booking->id }}</a> · {{ $booking->client?->name ?? '—' }}<br><span class="ap-muted">{{ $booking->category ? __($booking->category->name) : '—' }}</span></span>
                    <span class="ap-pill ap-pill-info" style="align-self:center">{{ $statusMeta[$booking->status->value][0] ?? $booking->status->value }}</span>
                </div>
            @empty
                <div class="ap-empty">{{ __('No bookings yet.') }}</div>
            @endforelse
        </div>
        <div class="ap-card">
            <h3>{{ __('Recent signups') }}</h3>
            <p class="ap-sub">{{ __('Newest accounts') }}</p>
            @forelse ($recent['users'] as $user)
                <div style="display:flex;justify-content:space-between;gap:.6rem;padding:.5rem 0;border-top:1px solid var(--ad-border);font-size:.85rem">
                    <span>{{ $user->name }}<br><span class="ap-muted">{{ $user->email ?? $user->phone ?? '—' }}</span></span>
                    <span class="ap-pill {{ $user->role === \App\Enums\UserRole::Client ? 'ap-pill-mute' : 'ap-pill-warn' }}" style="align-self:center">{{ $user->role === \App\Enums\UserRole::Client ? __('Client') : __('Professional') }}</span>
                </div>
            @empty
                <div class="ap-empty">{{ __('No users yet.') }}</div>
            @endforelse
        </div>
    </div>
</div>
