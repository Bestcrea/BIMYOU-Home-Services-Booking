<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TradespersonProfile;
use App\Models\User;

class TradespersonProfilePolicy
{
    public function view(User $user, TradespersonProfile $profile): bool
    {
        return $profile->user_id === $user->id;
    }

    public function update(User $user, TradespersonProfile $profile): bool
    {
        return $profile->user_id === $user->id;
    }
}
