<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ClientProfile;
use App\Models\User;

class ClientProfilePolicy
{
    public function view(User $user, ClientProfile $profile): bool
    {
        return $profile->user_id === $user->id;
    }

    public function update(User $user, ClientProfile $profile): bool
    {
        return $profile->user_id === $user->id;
    }
}
