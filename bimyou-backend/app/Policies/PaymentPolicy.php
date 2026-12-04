<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function refund(User $user, Payment $payment): bool
    {
        return $user->hasRole('admin') && $payment->status === PaymentStatus::Captured;
    }

    public function viewEarnings(User $user): bool
    {
        return $user->isTradesperson();
    }
}
