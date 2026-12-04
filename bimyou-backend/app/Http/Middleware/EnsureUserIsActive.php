<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Suspended (or deleted) accounts must lose API access immediately, not only
 * at the next login: their already-issued Sanctum tokens are revoked here.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->status !== UserStatus::Active) {
            $user->tokens()->delete();

            return response()->json(['message' => __('api.account_inactive')], 403);
        }

        return $next($request);
    }
}
