<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TradespersonService;
use App\Models\User;

class TradespersonServicePolicy
{
    public function create(User $user): bool
    {
        return $user->isTradesperson() && $user->tradespersonProfile !== null;
    }

    public function update(User $user, TradespersonService $service): bool
    {
        return $user->tradespersonProfile?->id === $service->tradesperson_id;
    }

    public function delete(User $user, TradespersonService $service): bool
    {
        return $user->tradespersonProfile?->id === $service->tradesperson_id;
    }
}
