<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TradespersonProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TradespersonProfile
 */
class TradespersonProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bio' => $this->bio,
            'address' => $this->address,
            'city' => $this->city,
            'years_experience' => $this->years_experience,
            'verification_status' => $this->verification_status->value,
            'service_radius_km' => $this->service_radius_km,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'rating_avg' => $this->rating_avg,
            'jobs_completed' => $this->jobs_completed,
            'services' => TradespersonServiceResource::collection($this->whenLoaded('services')),
            'documents' => DocumentResource::collection($this->whenLoaded('documents')),
        ];
    }
}
