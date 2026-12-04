<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyInquiryType;
use App\Enums\PropertyStatus;
use App\Models\Booking;
use App\Models\Favorite;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\Review;
use App\Models\User;
use App\Support\PeriodRange;
use Illuminate\Support\Collection;

/**
 * Real figures for the professional and the agent dashboards, over a chosen
 * period. Everything comes from the database: nothing is estimated.
 */
class DashboardStatsService
{
    /**
     * @return array<string, mixed>
     */
    public function tradesperson(User $user, PeriodRange $range): array
    {
        $profile = $user->tradespersonProfile;

        $captured = fn () => Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('tradesperson_id', $user->id))
            ->where('status', PaymentStatus::Captured->value);

        $revenue = fn (\Illuminate\Support\Carbon $from, \Illuminate\Support\Carbon $to) => (int) $captured()
            ->whereBetween('paid_at', [$from, $to])->sum('payout_amount');

        $bookings = Booking::query()
            ->where('tradesperson_id', $user->id)
            ->whereBetween('created_at', [$range->from, $range->to])
            ->get();

        $payments = $captured()->whereBetween('paid_at', [$range->from, $range->to])->get(['paid_at', 'payout_amount']);

        $reviews = Review::query()->where('tradesperson_id', $user->id);
        $services = $profile?->services()->get() ?? collect();

        $pending = Booking::query()
            ->where('status', BookingStatus::Pending->value)
            ->where(fn ($q) => $q->where('tradesperson_id', $user->id)
                ->orWhere(fn ($open) => $open->whereNull('tradesperson_id')->whereIn('category_id', $services->pluck('category_id'))))
            ->with(['client:id,name,phone,avatar_path', 'category'])
            ->latest()->limit(5)->get();

        return [
            'period' => $this->period($range),
            'revenue' => [
                'total' => $revenue(now()->setYear(2000)->startOfYear(), now()->endOfDay()),
                'today' => $revenue(now()->startOfDay(), now()->endOfDay()),
                'month' => $revenue(now()->startOfMonth(), now()->endOfMonth()),
                'year' => $revenue(now()->startOfYear(), now()->endOfYear()),
                'period' => (int) $payments->sum('payout_amount'),
            ],
            'bookings' => [
                'total' => $bookings->count(),
                'pending' => $bookings->where('status', BookingStatus::Pending)->count(),
                'confirmed' => $bookings->whereIn('status', [BookingStatus::Accepted, BookingStatus::InProgress])->count(),
                'completed' => $bookings->where('status', BookingStatus::Completed)->count(),
                'cancelled' => $bookings->where('status', BookingStatus::Cancelled)->count(),
            ],
            'services_count' => $services->count(),
            'categories_count' => $services->pluck('category_id')->unique()->count(),
            'clients_count' => Booking::query()->where('tradesperson_id', $user->id)->distinct('client_id')->count('client_id'),
            'reviews_count' => (clone $reviews)->count(),
            'rating_avg' => round((float) ($profile?->rating_avg ?? 0), 2),
            'latest_reviews' => (clone $reviews)->with('client:id,name')->latest()->limit(5)->get()
                ->map(fn (Review $r) => ['rating' => $r->rating, 'comment' => $r->comment, 'client' => $r->client?->name, 'created_at' => $r->created_at?->toIso8601String()])->values(),
            'new_requests' => $pending->map(fn (Booking $b) => [
                'id' => $b->id,
                'client' => $b->client?->name,
                'category' => $b->category?->name !== null ? __($b->category->name) : null,
                'scheduled_at' => $b->scheduled_at?->toIso8601String(),
                'address' => $b->address,
            ])->values(),
            'series' => [
                'bookings' => $this->series($range, $bookings->pluck('created_at')),
                'revenue' => $this->series($range, $payments->pluck('paid_at'), $payments->pluck('payout_amount')),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function agent(User $user, PeriodRange $range): array
    {
        $properties = Property::query()->where('user_id', $user->id);
        $byStatus = (clone $properties)->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $count = fn (PropertyStatus $s) => (int) ($byStatus[$s->value] ?? 0);

        $inquiries = PropertyInquiry::query()
            ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
            ->whereBetween('created_at', [$range->from, $range->to])
            ->get();

        $propertyIds = (clone $properties)->pluck('id');

        $interested = $inquiries->map(fn (PropertyInquiry $i) => $i->user_id !== null ? 'u'.$i->user_id : 'c'.mb_strtolower((string) ($i->email ?: $i->phone)))
            ->filter(fn ($key) => $key !== 'c')->unique()->count();

        $visits = $inquiries->where('type', PropertyInquiryType::Visit);

        $reviews = \App\Models\AgentReview::query()->where('agent_id', $user->id);

        return [
            'period' => $this->period($range),
            'listings' => [
                'total' => (int) $byStatus->sum(),
                'active' => $count(PropertyStatus::Published),
                'pending' => $count(PropertyStatus::Pending),
                'sold' => $count(PropertyStatus::Sold),
                'rented' => $count(PropertyStatus::Rented),
                'archived' => $count(PropertyStatus::Archived),
                'rejected' => $count(PropertyStatus::Rejected),
            ],
            'contact_requests' => $inquiries->count(),
            'interested_clients' => $interested,
            'favorites_received' => Favorite::query()->where('type', Favorite::PROPERTY)->whereIn('target_id', $propertyIds)->count(),
            'visits' => [
                'requested' => $visits->count(),
                'pending' => $visits->whereIn('status', [\App\Enums\PropertyInquiryStatus::New, \App\Enums\PropertyInquiryStatus::Read])->count(),
                'accepted' => $visits->where('status', \App\Enums\PropertyInquiryStatus::Accepted)->count(),
                'declined' => $visits->where('status', \App\Enums\PropertyInquiryStatus::Declined)->count(),
            ],
            'views_total' => (int) (clone $properties)->sum('views_count'),
            'reviews_count' => (clone $reviews)->count(),
            'rating_avg' => round((float) ($user->agentProfile?->rating_avg ?? 0), 2),
            'series' => [
                'requests' => $this->series($range, $inquiries->pluck('created_at')),
            ],
        ];
    }

    /**
     * @return array{key: string, from: string, to: string, bucket: string}
     */
    private function period(PeriodRange $range): array
    {
        return [
            'key' => $range->key,
            'from' => $range->from->toDateString(),
            'to' => $range->to->toDateString(),
            'bucket' => $range->bucket,
        ];
    }

    /**
     * Counts (or sums of $values) per bucket of the range, zero-filled so a chart can draw it as is.
     *
     * @param  Collection<int, \Illuminate\Support\Carbon|null>  $dates
     * @param  Collection<int, int|float>|null  $values
     * @return list<array{label: string, value: int}>
     */
    private function series(PeriodRange $range, Collection $dates, ?Collection $values = null): array
    {
        $buckets = $range->emptyBuckets();

        foreach ($dates->values() as $i => $date) {
            if ($date === null) {
                continue;
            }

            $label = $range->label($date);

            if (array_key_exists($label, $buckets)) {
                $buckets[$label] += $values !== null ? (int) ($values->values()[$i] ?? 0) : 1;
            }
        }

        return array_map(fn (string $label, int $value) => ['label' => $label, 'value' => $value], array_keys($buckets), array_values($buckets));
    }
}
