<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\User;
use Illuminate\Support\Carbon;

class AdminDashboardService
{
    /** Periods offered by the dashboard filter. */
    public const PERIODS = ['7d', '30d', '90d', '12m'];

    /**
     * @return array{
     *     active_bookings: int,
     *     gmv_this_month: int,
     *     new_signups_this_week: int,
     *     pending_verifications: int,
     *     pending_properties: int,
     *     published_properties: int
     * }
     */
    public function kpis(): array
    {
        $monthStart = Carbon::now()->startOfMonth();
        $weekStart = Carbon::now()->startOfWeek();

        return [
            'active_bookings' => Booking::query()
                ->whereIn('status', [
                    BookingStatus::Pending,
                    BookingStatus::Accepted,
                    BookingStatus::InProgress,
                ])
                ->count(),
            'gmv_this_month' => (int) Payment::query()
                ->where('status', PaymentStatus::Captured)
                ->where('paid_at', '>=', $monthStart)
                ->sum('amount'),
            'new_signups_this_week' => User::query()
                ->whereIn('role', [UserRole::Client, UserRole::Tradesperson, UserRole::Agent])
                ->where('created_at', '>=', $weekStart)
                ->count(),
            'pending_verifications' => TradespersonProfile::query()
                ->where('verification_status', VerificationStatus::Pending)
                ->count(),
            'pending_properties' => Property::query()
                ->where('status', PropertyStatus::Pending->value)
                ->count(),
            'published_properties' => Property::query()
                ->where('status', PropertyStatus::Published->value)
                ->count(),
        ];
    }

    /**
     * Time series and totals for the dashboard charts.
     *
     * @return array{
     *     period: string,
     *     unit: string,
     *     labels: list<string>,
     *     revenue: list<int>,
     *     clients: list<int>,
     *     pros: list<int>,
     *     bookings: list<int>,
     *     totals: array{revenue: int, signups: int, bookings: int, completed: int},
     *     previous: array{revenue: int, signups: int, bookings: int, completed: int},
     *     status: array<string, int>,
     *     categories: list<array{name: string, count: int}>,
     *     users: array{total: int, clients: int, pros: int}
     * }
     */
    public function overview(string $period, ?string $from = null, ?string $to = null, ?int $categoryId = null): array
    {
        [$period, $start, $end, $unit] = $this->resolveRange($period, $from, $to);
        $categoryIds = $this->categoryIds($categoryId);
        $span = $start->diffInSeconds($end);
        $previousEnd = $start->copy()->subSecond();
        $previousStart = $previousEnd->copy()->subSeconds($span);

        // Buckets: one per day, ISO week or month, labelled for the axis.
        $buckets = [];
        $cursor = $start->copy();

        while ($cursor <= $end) {
            $buckets[$this->bucketKey($cursor, $unit)] = $unit === 'month'
                ? $cursor->copy()->locale(app()->getLocale())->translatedFormat('M')
                : $cursor->format('d/m');
            $cursor = match ($unit) {
                'month' => $cursor->copy()->addMonth(),
                'week' => $cursor->copy()->addWeek(),
                default => $cursor->copy()->addDay(),
            };
        }

        $zero = array_fill_keys(array_keys($buckets), 0);
        $revenue = $zero;
        $clients = $zero;
        $pros = $zero;
        $bookingCounts = $zero;

        $payments = Payment::query()
            ->where('status', PaymentStatus::Captured)
            ->whereBetween('paid_at', [$start, $end])
            ->when($categoryIds !== null, fn ($q) => $q->whereIn('booking_id', Booking::query()->whereIn('category_id', $categoryIds)->select('id')))
            ->get(['amount', 'paid_at']);

        foreach ($payments as $payment) {
            $key = $this->bucketKey($payment->paid_at, $unit);

            if (isset($revenue[$key])) {
                $revenue[$key] += (int) $payment->amount;
            }
        }

        $signups = User::query()
            ->whereIn('role', [UserRole::Client, UserRole::Tradesperson, UserRole::Agent])
            ->whereBetween('created_at', [$start, $end])
            ->get(['role', 'created_at']);

        foreach ($signups as $user) {
            $key = $this->bucketKey($user->created_at, $unit);

            if (! isset($clients[$key])) {
                continue;
            }

            if ($user->role === UserRole::Client) {
                $clients[$key]++;
            } else {
                $pros[$key]++;
            }
        }

        $bookings = Booking::query()
            ->with('category:id,name')
            ->whereBetween('created_at', [$start, $end])
            ->when($categoryIds !== null, fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->get(['id', 'status', 'category_id', 'created_at']);

        $status = array_fill_keys(array_map(fn (BookingStatus $s): string => $s->value, BookingStatus::cases()), 0);
        $perCategory = [];

        foreach ($bookings as $booking) {
            $key = $this->bucketKey($booking->created_at, $unit);

            if (isset($bookingCounts[$key])) {
                $bookingCounts[$key]++;
            }

            $status[$booking->status->value]++;
            $name = $booking->category?->name ?? '—';
            $perCategory[$name] = ($perCategory[$name] ?? 0) + 1;
        }

        arsort($perCategory);
        $categories = [];

        foreach (array_slice($perCategory, 0, 6, true) as $name => $count) {
            $categories[] = ['name' => (string) $name, 'count' => $count];
        }

        return [
            'period' => $period,
            'unit' => $unit,
            'labels' => array_values($buckets),
            'revenue' => array_values($revenue),
            'clients' => array_values($clients),
            'pros' => array_values($pros),
            'bookings' => array_values($bookingCounts),
            'totals' => [
                'revenue' => array_sum($revenue),
                'signups' => array_sum($clients) + array_sum($pros),
                'bookings' => $bookings->count(),
                'completed' => $status[BookingStatus::Completed->value],
            ],
            'previous' => $this->totalsBetween($previousStart, $previousEnd, $categoryIds),
            'range' => ['from' => $start->format('Y-m-d'), 'to' => $end->format('Y-m-d')],
            'status' => $status,
            'categories' => $categories,
            'users' => [
                'total' => User::query()->whereIn('role', [UserRole::Client, UserRole::Tradesperson, UserRole::Agent])->count(),
                'clients' => User::query()->where('role', UserRole::Client)->count(),
                'pros' => User::query()->where('role', UserRole::Tradesperson)->count(),
            ],
        ];
    }

    /**
     * Resolve the preset or custom date range into a start, an end and a bucket unit.
     *
     * @return array{0: string, 1: Carbon, 2: Carbon, 3: string}
     */
    public function resolveRange(string $period, ?string $from = null, ?string $to = null): array
    {
        $now = Carbon::now();
        $end = $now->copy()->endOfDay();

        if ($period === 'custom') {
            $start = $this->parseDate($from);
            $customEnd = $this->parseDate($to);

            if ($start !== null && $customEnd !== null && $start <= $customEnd) {
                $end = $customEnd->copy()->endOfDay();

                if ($end > $now->copy()->endOfDay()) {
                    $end = $now->copy()->endOfDay();
                }

                $start = $start->copy()->startOfDay();

                if ($start > $end) {
                    $start = $end->copy()->startOfDay();
                }

                // At most one year at a time keeps the charts readable.
                $days = (int) round($start->diffInDays($end->copy()->startOfDay(), true)) + 1;

                if ($days > 366) {
                    $start = $end->copy()->subDays(365)->startOfDay();
                    $days = 366;
                }

                $unit = $days <= 31 ? 'day' : ($days <= 120 ? 'week' : 'month');
                $start = match ($unit) {
                    'month' => $start->copy()->startOfMonth(),
                    'week' => $start->copy()->startOfWeek(),
                    default => $start,
                };

                return ['custom', $start, $end, $unit];
            }

            $period = '30d';
        }

        $period = in_array($period, self::PERIODS, true) ? $period : '30d';

        if ($period === '12m') {
            return [$period, $now->copy()->startOfMonth()->subMonths(11), $end, 'month'];
        }

        $days = ['7d' => 7, '30d' => 30, '90d' => 90][$period];
        $unit = $days <= 30 ? 'day' : 'week';
        $start = $now->copy()->subDays($days - 1)->startOfDay();

        return [$period, $unit === 'week' ? $start->startOfWeek() : $start, $end, $unit];
    }

    /**
     * A category and its sub-categories, or null for "all categories".
     *
     * @return list<int>|null
     */
    private function categoryIds(?int $categoryId): ?array
    {
        if ($categoryId === null || $categoryId <= 0) {
            return null;
        }

        return ServiceCategory::query()
            ->where('id', $categoryId)
            ->orWhere('parent_id', $categoryId)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function parseDate(?string $value): ?Carbon
    {
        if ($value === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date === false || $date->format('Y-m-d') !== $value ? null : $date->startOfDay();
    }

    /**
     * Latest activity shown under the charts.
     *
     * @return array{bookings: \Illuminate\Support\Collection<int, Booking>, users: \Illuminate\Support\Collection<int, User>}
     */
    public function recent(int $limit = 6): array
    {
        return [
            'bookings' => Booking::query()
                ->with(['client:id,name', 'tradesperson:id,name', 'category:id,name'])
                ->latest()
                ->limit($limit)
                ->get(),
            'users' => User::query()
                ->whereIn('role', [UserRole::Client, UserRole::Tradesperson, UserRole::Agent])
                ->latest()
                ->limit($limit)
                ->get(),
        ];
    }

    /**
     * @return array{revenue: int, signups: int, bookings: int, completed: int}
     */
    private function totalsBetween(Carbon $from, Carbon $to, ?array $categoryIds = null): array
    {
        return [
            'revenue' => (int) Payment::query()
                ->where('status', PaymentStatus::Captured)
                ->whereBetween('paid_at', [$from, $to])
                ->when($categoryIds !== null, fn ($q) => $q->whereIn('booking_id', Booking::query()->whereIn('category_id', $categoryIds)->select('id')))
                ->sum('amount'),
            'signups' => User::query()
                ->whereIn('role', [UserRole::Client, UserRole::Tradesperson, UserRole::Agent])
                ->whereBetween('created_at', [$from, $to])
                ->count(),
            'bookings' => Booking::query()
                ->whereBetween('created_at', [$from, $to])
                ->when($categoryIds !== null, fn ($q) => $q->whereIn('category_id', $categoryIds))
                ->count(),
            'completed' => Booking::query()
                ->where('status', BookingStatus::Completed)
                ->whereBetween('created_at', [$from, $to])
                ->when($categoryIds !== null, fn ($q) => $q->whereIn('category_id', $categoryIds))
                ->count(),
        ];
    }

    private function bucketKey(Carbon $date, string $unit): string
    {
        return match ($unit) {
            'month' => $date->format('Y-m'),
            'week' => $date->copy()->startOfWeek()->format('Y-m-d'),
            default => $date->format('Y-m-d'),
        };
    }
}
