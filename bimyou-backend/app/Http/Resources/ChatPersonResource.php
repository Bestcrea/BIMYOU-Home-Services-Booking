<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What one person may see of another in the chat: name, picture and which
 * kind of account they are. Never the e-mail address.
 *
 * @mixin User
 */
class ChatPersonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $agent = $this->relationLoaded('agentProfile') ? $this->agentProfile : null;
        $pro = $this->relationLoaded('tradespersonProfile') ? $this->tradespersonProfile : null;

        $kind = match (true) {
            $agent !== null && $agent->verification_status->value === 'approved' => 'agent',
            $pro !== null && $pro->verification_status->value === 'approved' => 'professional',
            default => 'client',
        };

        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_url' => Uploads::url($this->avatar_path),
            'kind' => $kind,
            'subtitle' => $kind === 'agent' ? $agent?->agency_name : null,
            'city' => $kind === 'agent' ? $agent?->city : ($kind === 'professional' ? $pro?->city : null),
        ];
    }
}
