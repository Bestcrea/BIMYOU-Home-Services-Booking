<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TradespersonProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TradespersonProfile
 */
class TradespersonSearchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->user_id,
            'profile_id' => $this->id,
            'name' => $this->user?->name,
            'avatar_path' => $this->user?->avatar_path,
            'avatar_url' => \App\Support\Uploads::url($this->user?->avatar_path),
            'city' => $this->city,
            'bio' => $this->bio,
            'years_experience' => $this->years_experience,
            'rating_avg' => $this->rating_avg,
            'jobs_completed' => $this->jobs_completed,
            'service_radius_km' => $this->service_radius_km,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'distance_km' => $this->when(
                isset($this->distance_km),
                fn () => round((float) $this->distance_km, 2),
            ),
            'services' => TradespersonServiceResource::collection($this->whenLoaded('services')),
        ];
    }
}
