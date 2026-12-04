<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardStatsService;
use App\Support\PeriodRange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dashboard figures of the professional and of the real-estate agent, with the
 * period filter: today, this month, this year or a custom range.
 */
class StatsController extends Controller
{
    public function __construct(private readonly DashboardStatsService $stats) {}

    public function tradesperson(Request $request): JsonResponse
    {
        $user = $this->user($request, UserRole::Tradesperson);

        return response()->json(['data' => $this->stats->tradesperson($user, $this->range($request))]);
    }

    public function agent(Request $request): JsonResponse
    {
        $user = $this->user($request, UserRole::Agent);

        return response()->json(['data' => $this->stats->agent($user, $this->range($request))]);
    }

    private function range(Request $request): PeriodRange
    {
        $data = $request->validate([
            'period' => ['nullable', 'string', 'in:'.implode(',', PeriodRange::PERIODS)],
            'from' => ['required_if:period,custom', 'nullable', 'date'],
            'to' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:from'],
        ]);

        $range = PeriodRange::make($data['period'] ?? 'month', $data['from'] ?? null, $data['to'] ?? null);

        // A custom range is limited to three years so a chart stays readable.
        abort_if($range->from->diffInDays($range->to) > 1100, 422, __('Choose a period of three years at most.'));

        return $range;
    }

    private function user(Request $request, UserRole $role): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->role === $role, 403);

        return $user;
    }
}
