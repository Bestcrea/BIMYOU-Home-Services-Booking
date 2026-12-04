<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

/**
 * Abstraction over the push-notification provider (FCM/APNs). The default
 * binding is a logging stub; swap it for a real provider in
 * AppServiceProvider once push credentials are available.
 */
interface PushServiceInterface
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(User $user, string $type, array $payload): void;
}
