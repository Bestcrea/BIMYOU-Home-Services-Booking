<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Signs a user out of everything after a password change or reset: mobile app
 * tokens, remember-me cookies and (with the database session driver) the web
 * sessions of other browsers.
 */
class SessionRevocationService
{
    /**
     * @param  string|null  $keepSessionId  web session to keep (the caller's own); null revokes all
     */
    public function revokeOthers(User $user, ?string $keepSessionId = null): void
    {
        // The Flutter apps use Sanctum tokens; the web has none of its own.
        $user->tokens()->delete();

        // A new remember token invalidates every "remember me" cookie.
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($keepSessionId !== null, fn ($query) => $query->where('id', '!=', $keepSessionId))
            ->delete();
    }
}
