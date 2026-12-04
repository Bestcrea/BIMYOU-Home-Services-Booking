<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public card of a real-estate agent (never exposes the e-mail address).
 *
 * @mixin User
 */
class AgentCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->agentProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_url' => Uploads::url($this->avatar_path),
            'agency_name' => $profile?->agency_name,
            'city' => $profile?->city,
            'bio' => $profile?->bio,
            'years_experience' => $profile?->years_experience,
            'rating_avg' => $profile?->rating_avg,
            'phone' => $this->phone,
            'whatsapp' => $profile?->whatsapp ?? $this->phone,
            'listings_count' => $this->whenCounted('publishedProperties'),
        ];
    }
}
