<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PushServiceInterface;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Stub push implementation: logs what would have been sent instead of
 * calling a real provider. Bound in AppServiceProvider; replace with an
 * FCM/APNs-backed implementation when credentials are configured.
 */
class LogPushService implements PushServiceInterface
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(User $user, string $type, array $payload): void
    {
        Log::info('push.stub', [
            'user_id' => $user->id,
            'type' => $type,
            'payload' => $payload,
        ]);
    }
}
