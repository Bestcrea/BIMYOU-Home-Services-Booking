<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyInquiryStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PropertyInquiry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Summary figures for the home screen of the app (same numbers as the web dashboards). */
class DashboardController extends Controller
{
    public function client(Request $request): JsonResponse
    {
        $user = $this->user($request, UserRole::Client);

        $bookings = Booking::query()->where('client_id', $user->id)->with('review')->get();

        $active = $bookings->filter(fn (Booking $b) => in_array($b->status, [
            BookingStatus::Pending, BookingStatus::Accepted, BookingStatus::InProgress,
        ], true));

        $spent = (int) Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('client_id', $user->id))
            ->where('status', PaymentStatus::Captured)
            ->sum('amount');

        return response()->json(['data' => [
            'total' => $bookings->count(),
            'active' => $active->count(),
            'completed' => $bookings->where('status', BookingStatus::Completed)->count(),
            'favorites' => $user->favoriteTradespeople()->count(),
            'reviews' => Review::query()->where('client_id', $user->id)->count(),
            'unreviewed' => $bookings->filter(fn (Booking $b) => $b->status === BookingStatus::Completed
                && $b->tradesperson_id !== null && $b->review === null)->count(),
            'spent' => $spent,
            'unread_notifications' => $user->appNotifications()->whereNull('read_at')->count(),
            'months' => $this->lastSixMonths($bookings->pluck('created_at')),
        ]]);
    }

    public function tradesperson(Request $request): JsonResponse
    {
        $user = $this->user($request, UserRole::Tradesperson);
        $user->load('tradespersonProfile.services');
        $profile = $user->tradespersonProfile;

        $jobs = Booking::query()->where('tradesperson_id', $user->id)->get();

        $requests = Booking::query()
            ->whereIn('category_id', $profile?->services->pluck('category_id') ?? [])
            ->where('status', BookingStatus::Pending)
            ->whereNull('tradesperson_id')
            ->count();

        $earnings = (int) Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('tradesperson_id', $user->id))
            ->where('status', PaymentStatus::Captured)
            ->sum('payout_amount');

        $portfolio = (int) $profile?->portfolioImages()->count();
        $services = $profile?->services ?? collect();

        return response()->json(['data' => [
            'active' => $jobs->whereIn('status', [BookingStatus::Accepted, BookingStatus::InProgress])->count(),
            'completed' => $jobs->where('status', BookingStatus::Completed)->count(),
            'requests' => $requests,
            'rating' => (float) ($profile?->rating_avg ?? 0),
            'reviews' => Review::query()->where('tradesperson_id', $user->id)->count(),
            'portfolio' => $portfolio,
            'earnings' => $earnings,
            'missions' => $services->count(),
            'property_inquiries' => PropertyInquiry::query()
                ->where('status', PropertyInquiryStatus::New->value)
                ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
                ->count(),
            'unread_notifications' => $user->appNotifications()->whereNull('read_at')->count(),
            'profile_steps' => [
                ['key' => 'photo', 'done' => (bool) $user->avatar_path],
                ['key' => 'bio', 'done' => filled($profile?->bio)],
                ['key' => 'city', 'done' => filled($profile?->city)],
                ['key' => 'mission', 'done' => $services->isNotEmpty()],
                ['key' => 'portfolio', 'done' => $portfolio > 0],
            ],
            'months' => $this->lastSixMonths($jobs->pluck('created_at')),
        ]]);
    }

    private function user(Request $request, UserRole $role): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === $role, 403);

        return $user;
    }

    /**
     * @param  Collection<int, \Illuminate\Support\Carbon|null>  $dates
     * @return list<array{month: string, value: int}>
     */
    private function lastSixMonths(Collection $dates): array
    {
        $months = [];

        for ($i = 5; $i >= 0; $i--) {
            $months[now()->startOfMonth()->subMonths($i)->format('Y-m')] = 0;
        }

        foreach ($dates as $date) {
            $key = $date?->format('Y-m');

            if ($key !== null && isset($months[$key])) {
                $months[$key]++;
            }
        }

        return array_map(fn (string $m, int $v) => ['month' => $m, 'value' => $v], array_keys($months), array_values($months));
    }
}
