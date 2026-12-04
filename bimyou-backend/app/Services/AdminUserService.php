<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;

class AdminUserService
{
    public function suspend(User $user): User
    {
        $user->forceFill(['status' => UserStatus::Suspended])->save();

        return $user->fresh();
    }

    public function reinstate(User $user): User
    {
        $user->forceFill(['status' => UserStatus::Active])->save();

        return $user->fresh();
    }
}
