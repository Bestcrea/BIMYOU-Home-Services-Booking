<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\AdminRoleService;
use Livewire\WithPagination;

class Roles extends AdminComponent
{
    use WithPagination;

    public string $search = '';

    public function assign(int $userId, string $role, AdminRoleService $roles): void
    {
        $user = User::query()->findOrFail($userId);
        $roles->assign($user, $role);
        session()->flash('status', "Assigned {$role} role.");
    }

    public function revoke(int $userId, string $role, AdminRoleService $roles): void
    {
        $user = User::query()->findOrFail($userId);
        $roles->revoke($user, $role);
        session()->flash('status', "Revoked {$role} role.");
    }

    public function render()
    {
        $staff = User::query()
            ->role('admin')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->latest()
            ->paginate(15);

        return view('livewire.admin.roles', ['staff' => $staff]);
    }
}
