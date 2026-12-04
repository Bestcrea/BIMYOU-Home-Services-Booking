<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
abstract class AdminComponent extends Component
{
    protected function canAccessPayouts(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasAnyRole(['admin', 'finance']);
    }

    protected function canAccessRoles(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasRole('admin');
    }
}
