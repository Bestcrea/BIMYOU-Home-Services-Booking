<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\VerificationStatus;
use App\Models\TradespersonProfile;
use App\Services\VerificationService;
use App\Support\Uploads;
use Livewire\WithPagination;

class VerificationQueue extends AdminComponent
{
    use WithPagination;

    public function approve(int $profileId, VerificationService $verification): void
    {
        $profile = TradespersonProfile::query()->findOrFail($profileId);
        $verification->approve($profile);
        session()->flash('status', 'Tradesperson approved.');
    }

    public function reject(int $profileId, VerificationService $verification): void
    {
        $profile = TradespersonProfile::query()->findOrFail($profileId);
        $verification->reject($profile);
        session()->flash('status', 'Tradesperson rejected.');
    }

    public function render()
    {
        $profiles = TradespersonProfile::query()
            ->with(['user', 'documents'])
            ->where('verification_status', VerificationStatus::Pending)
            ->latest()
            ->paginate(10);

        return view('livewire.admin.verification-queue', [
            'profiles' => $profiles,
            'uploads' => Uploads::class,
        ]);
    }
}
