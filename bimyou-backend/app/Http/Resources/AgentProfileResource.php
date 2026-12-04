<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AgentProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AgentProfile
 */
class AgentProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'agency_name' => $this->agency_name,
            'whatsapp' => $this->whatsapp,
            'license_number' => $this->license_number,
            'bio' => $this->bio,
            'address' => $this->address,
            'city' => $this->city,
            'lat' => $this->lat !== null ? (float) $this->lat : null,
            'lng' => $this->lng !== null ? (float) $this->lng : null,
            'years_experience' => $this->years_experience,
            'verification_status' => $this->verification_status->value,
            'rating_avg' => $this->rating_avg,
        ];
    }
}
