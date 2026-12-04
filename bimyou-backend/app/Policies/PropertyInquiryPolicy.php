<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PropertyInquiry;
use App\Models\User;

/**
 * Inquiries belong to the owner of the property they were sent about.
 */
class PropertyInquiryPolicy
{
    public function view(User $user, PropertyInquiry $inquiry): bool
    {
        return $user->id === $inquiry->property?->user_id;
    }

    public function update(User $user, PropertyInquiry $inquiry): bool
    {
        return $this->view($user, $inquiry);
    }
}
