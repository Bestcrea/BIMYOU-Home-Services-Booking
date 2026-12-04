<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function create(User $user): bool
    {
        return $user->isTradesperson() && $user->tradespersonProfile !== null;
    }

    public function view(User $user, Document $document): bool
    {
        return $user->tradespersonProfile?->id === $document->tradesperson_id;
    }
}
