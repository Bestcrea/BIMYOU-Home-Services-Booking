<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Account;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\TradespersonProfile;
use App\Models\User;

/**
 * Shared helpers of the signed-in client / professional dashboards.
 */
abstract class BaseController extends Controller
{
    protected function me(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    protected function client(): User
    {
        $user = $this->me();
        abort_unless($user->role === UserRole::Client, 403);

        return $user;
    }

    protected function pro(): User
    {
        $user = $this->me();
        abort_unless($user->role === UserRole::Tradesperson, 403);

        return $user;
    }

    protected function agent(): User
    {
        $user = $this->me();
        abort_unless($user->role === UserRole::Agent, 403);

        return $user;
    }

    /**
     * The period chosen with the filter buttons (today / month / year / custom).
     */
    protected function period(\Illuminate\Http\Request $request): \App\Support\PeriodRange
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

    protected function proProfile(User $user): TradespersonProfile
    {
        $profile = $user->tradespersonProfile;

        if ($profile === null) {
            $profile = $user->tradespersonProfile()->create([
                'verification_status' => \App\Enums\VerificationStatus::Pending,
            ]);
        }

        return $profile;
    }
}
