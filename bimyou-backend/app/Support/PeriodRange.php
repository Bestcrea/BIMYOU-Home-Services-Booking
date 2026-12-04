<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The period chosen on a dashboard: today, this month, this year, or a custom
 * range. The chart groups by day for short ranges and by month for long ones.
 */
final class PeriodRange
{
    public const PERIODS = ['today', 'month', 'year', 'custom'];

    public function __construct(
        public readonly string $key,
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly string $bucket,
    ) {}

    public static function make(string $period, ?string $from = null, ?string $to = null): self
    {
        $now = now();

        return match ($period) {
            'today' => new self('today', $now->copy()->startOfDay(), $now->copy()->endOfDay(), 'hour'),
            'year' => new self('year', $now->copy()->startOfYear(), $now->copy()->endOfYear(), 'month'),
            'custom' => self::custom($from, $to),
            default => new self('month', $now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'day'),
        };
    }

    private static function custom(?string $from, ?string $to): self
    {
        $start = Carbon::parse($from ?? now()->startOfMonth())->startOfDay();
        $end = Carbon::parse($to ?? now())->endOfDay();

        return new self('custom', $start, $end, $start->diffInDays($end) > 62 ? 'month' : 'day');
    }

    /**
     * Ordered, empty buckets of the range, keyed by their label.
     *
     * @return array<string, int>
     */
    public function emptyBuckets(): array
    {
        $buckets = [];
        $cursor = $this->from->copy();

        while ($cursor->lte($this->to)) {
            $buckets[$this->label($cursor)] = 0;
            $cursor = match ($this->bucket) {
                'hour' => $cursor->addHour(),
                'month' => $cursor->addMonthNoOverflow()->startOfMonth(),
                default => $cursor->addDay(),
            };
        }

        return $buckets;
    }

    public function label(Carbon $date): string
    {
        return match ($this->bucket) {
            'hour' => $date->format('H:00'),
            'month' => $date->format('Y-m'),
            default => $date->format('Y-m-d'),
        };
    }
}
