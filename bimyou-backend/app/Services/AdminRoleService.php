<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class AdminRoleService
{
    private const MANAGEABLE_ROLES = ['support', 'finance'];

    public function assign(User $user, string $role): User
    {
        $this->assertManageableRole($role);

        if (! $user->hasRole('admin')) {
            throw ValidationException::withMessages([
                'user' => ['Only admin staff accounts can receive sub-roles.'],
            ]);
        }

        $user->assignRole($role);

        return $user->fresh();
    }

    public function revoke(User $user, string $role): User
    {
        $this->assertManageableRole($role);

        $user->removeRole($role);

        return $user->fresh();
    }

    private function assertManageableRole(string $role): void
    {
        if (! in_array($role, self::MANAGEABLE_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => ['Only support and finance roles can be managed here.'],
            ]);
        }
    }
}
