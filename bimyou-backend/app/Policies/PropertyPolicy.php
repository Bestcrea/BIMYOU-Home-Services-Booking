<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    /**
     * Active professionals and real-estate agents publish properties.
     */
    public function create(User $user): bool
    {
        return $user->canPublishProperties() && $user->status === UserStatus::Active;
    }

    /**
     * Published listings are public; the others are visible to their owner only.
     */
    public function view(?User $user, Property $property): bool
    {
        return $property->isPublished() || ($user !== null && $user->id === $property->user_id);
    }

    public function update(User $user, Property $property): bool
    {
        return $user->canPublishProperties() && $user->id === $property->user_id;
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->update($user, $property);
    }
}
