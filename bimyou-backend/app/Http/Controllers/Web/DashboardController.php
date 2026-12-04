<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyInquiryStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PropertyInquiry;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        if ($user->role === UserRole::Client) {
            return $this->clientDashboard($user);
        }

        if ($user->role === UserRole::Tradesperson) {
            return $this->tradespersonDashboard($user);
        }

        if ($user->role === UserRole::Agent) {
            return $this->agentDashboard($user);
        }

        return redirect()->route('home');
    }

    private function agentDashboard(User $user): View
    {
        $range = $this->period(request());
        $user->load('agentProfile');

        return view('account.agent.overview', [
            'user' => $user,
            'profile' => $user->agentProfile,
            'stats' => app(\App\Services\DashboardStatsService::class)->agent($user, $range),
            'range' => $range,
            'recentInquiries' => PropertyInquiry::query()
                ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
                ->with('property:id,title,slug')
                ->latest('id')->limit(5)->get(),
        ]);
    }

    private function period(\Illuminate\Http\Request $request): \App\Support\PeriodRange
    {
        $data = $request->validate([
            'period' => ['nullable', 'string', 'in:'.implode(',', \App\Support\PeriodRange::PERIODS)],
            'from' => ['required_if:period,custom', 'nullable', 'date'],
            'to' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:from'],
        ]);

        $range = \App\Support\PeriodRange::make($data['period'] ?? 'month', $data['from'] ?? null, $data['to'] ?? null);
        abort_if($range->from->diffInDays($range->to) > 1100, 422);

        return $range;
    }

    /**
     * Number of rows per month for the last six months (oldest first), for the bar charts.
     *
     * @param  Collection<int, Carbon|null>  $dates
     * @return list<array{label: string, value: int}>
     */
    private function lastSixMonths(Collection $dates): array
    {
        $months = [];

        for ($i = 5; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonths($i);
            $months[$start->format('Y-m')] = ['label' => $start->translatedFormat('M'), 'value' => 0];
        }

        foreach ($dates as $date) {
            if ($date === null) {
                continue;
            }

            $key = $date->format('Y-m');

            if (isset($months[$key])) {
                $months[$key]['value']++;
            }
        }

        return array_values($months);
    }

    private function clientDashboard(User $user): View
    {
        $bookings = Booking::query()
            ->where('client_id', $user->id)
            ->with(['category', 'tradesperson', 'payment', 'review'])
            ->latest()
            ->get();

        $activeBookings = $bookings->filter(fn (Booking $b) => in_array($b->status, [
            BookingStatus::Pending,
            BookingStatus::Accepted,
            BookingStatus::InProgress,
        ], true))->values();

        $unreviewed = $bookings->filter(fn (Booking $b) => $b->status === BookingStatus::Completed
            && $b->tradesperson_id !== null && $b->review === null)->count();

        $spent = (int) Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('client_id', $user->id))
            ->where('status', PaymentStatus::Captured)
            ->sum('amount');

        return view('account.client.overview', [
            'user' => $user,
            'bookings' => $bookings,
            'activeBookings' => $activeBookings,
            'recent' => $bookings->take(5),
            'stats' => [
                'total' => $bookings->count(),
                'active' => $activeBookings->count(),
                'completed' => $bookings->where('status', BookingStatus::Completed)->count(),
                'favorites' => $user->favoriteTradespeople()->count(),
                'reviews' => Review::query()->where('client_id', $user->id)->count(),
                'unreviewed' => $unreviewed,
                'spent' => $spent,
            ],
            'months' => $this->lastSixMonths($bookings->pluck('created_at')),
            'favorites' => $user->favoriteTradespeople()->with('tradespersonProfile')->limit(4)->get(),
            'categories' => ServiceCategory::query()->whereNull('parent_id')->orderBy('name')->limit(8)->get(),
            'notifications' => $user->appNotifications()->latest()->limit(4)->get(),
        ]);
    }

    private function tradespersonDashboard(User $user): View
    {
        $user->load('tradespersonProfile.services.category');
        $profile = $user->tradespersonProfile;

        $categoryIds = $profile?->services->pluck('category_id') ?? collect();

        $jobs = Booking::query()
            ->where('tradesperson_id', $user->id)
            ->with(['category', 'client'])
            ->latest()
            ->get();

        $pendingRequests = Booking::query()
            ->whereIn('category_id', $categoryIds)
            ->where('status', BookingStatus::Pending)
            ->whereNull('tradesperson_id')
            ->with(['category', 'client'])
            ->latest()
            ->limit(10)
            ->get();

        $earnings = (int) Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('tradesperson_id', $user->id))
            ->where('status', PaymentStatus::Captured)
            ->sum('payout_amount');

        $services = $profile?->services ?? collect();

        // Profile completeness (shown as a progress meter with the missing steps).
        $steps = [
            ['done' => (bool) $user->avatar_path, 'label' => __('Add a profile photo'), 'route' => 'dash.profile'],
            ['done' => filled($profile?->bio), 'label' => __('Describe yourself'), 'route' => 'dash.profile'],
            ['done' => filled($profile?->city), 'label' => __('Set your city'), 'route' => 'dash.profile'],
            ['done' => $services->isNotEmpty(), 'label' => __('Add at least one service with a price'), 'route' => 'dash.my-services'],
            ['done' => (int) $profile?->portfolioImages()->count() > 0, 'label' => __('Show photos of your work'), 'route' => 'dash.portfolio'],
        ];

        $range = $this->period(request());

        return view('account.pro.overview', [
            'range' => $range,
            'periodStats' => app(\App\Services\DashboardStatsService::class)->tradesperson($user, $range),
            'user' => $user,
            'profile' => $profile,
            'jobs' => $jobs,
            'recent' => $jobs->take(5),
            'pendingRequests' => $pendingRequests,
            'earnings' => $earnings,
            'services' => $services,
            'steps' => $steps,
            'stats' => [
                'active' => $jobs->whereIn('status', [BookingStatus::Accepted, BookingStatus::InProgress])->count(),
                'completed' => $jobs->where('status', BookingStatus::Completed)->count(),
                'requests' => $pendingRequests->count(),
                'rating' => (float) ($profile?->rating_avg ?? 0),
                'reviews' => Review::query()->where('tradesperson_id', $user->id)->count(),
                'portfolio' => (int) $profile?->portfolioImages()->count(),
            ],
            'months' => $this->lastSixMonths($jobs->pluck('created_at')),
            'notifications' => $user->appNotifications()->latest()->limit(4)->get(),
            'newPropertyInquiries' => PropertyInquiry::query()
                ->where('status', PropertyInquiryStatus::New->value)
                ->whereHas('property', fn ($q) => $q->where('user_id', $user->id))
                ->count(),
        ]);
    }
}
