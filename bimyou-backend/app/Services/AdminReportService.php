<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AdminReportService
{
    /**
     * @return Collection<int, array{week: string, revenue: int, payments: int}>
     */
    public function revenueByWeek(int $weeks = 8): Collection
    {
        $start = Carbon::now()->subWeeks($weeks - 1)->startOfWeek();

        return Payment::query()
            ->where('status', PaymentStatus::Captured)
            ->where('paid_at', '>=', $start)
            ->orderBy('paid_at')
            ->get()
            ->groupBy(fn (Payment $payment) => $payment->paid_at?->format('Y-\WW') ?? 'unknown')
            ->map(fn (Collection $group, string $week) => [
                'week' => $week,
                'revenue' => (int) $group->sum('amount'),
                'payments' => $group->count(),
            ])
            ->values();
    }

    /**
     * @return Collection<int, object{category: string, bookings: int}>
     */
    public function bookingsByCategory(): Collection
    {
        return Booking::query()
            ->join('service_categories', 'bookings.category_id', '=', 'service_categories.id')
            ->selectRaw('service_categories.name as category, COUNT(*) as bookings')
            ->groupBy('service_categories.name')
            ->orderByDesc('bookings')
            ->get();
    }

    /**
     * @return Collection<int, array{date: string, signups: int}>
     */
    public function signupsOverTime(int $days = 30): Collection
    {
        $start = Carbon::now()->subDays($days - 1)->startOfDay();

        return User::query()
            ->whereIn('role', [UserRole::Client, UserRole::Tradesperson, UserRole::Agent])
            ->where('created_at', '>=', $start)
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn (User $user) => $user->created_at->toDateString())
            ->map(fn (Collection $group, string $date) => [
                'date' => $date,
                'signups' => $group->count(),
            ])
            ->values();
    }
}
