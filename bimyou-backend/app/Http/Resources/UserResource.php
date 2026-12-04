<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'status' => $this->status->value,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'phone_verified_at' => $this->phone_verified_at?->toIso8601String(),
            'avatar_path' => $this->avatar_path,
            'avatar_url' => \App\Support\Uploads::url($this->avatar_path),
            'client_profile' => $this->when(
                $this->clientProfile !== null,
                fn () => new ClientProfileResource($this->clientProfile),
            ),
            'tradesperson_profile' => $this->when(
                $this->tradespersonProfile !== null,
                fn () => new TradespersonProfileResource($this->tradespersonProfile),
            ),
            'agent_profile' => $this->when(
                $this->agentProfile !== null,
                fn () => new AgentProfileResource($this->agentProfile),
            ),
            // The spaces this account can switch to.
            // Only when the three profiles were loaded (the account of the
            // signed-in person), so lists of other users cost no extra query.
            'roles' => $this->when(
                $this->relationLoaded('clientProfile') && $this->relationLoaded('tradespersonProfile') && $this->relationLoaded('agentProfile'),
                fn () => array_map(fn ($role) => $role->value, $this->availableRoles()),
            ),
        ];
    }
}
