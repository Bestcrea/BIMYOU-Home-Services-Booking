<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class TradespersonPublicResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->tradespersonProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_path' => $this->avatar_path,
            'avatar_url' => \App\Support\Uploads::url($this->avatar_path),
            'city' => $profile?->city,
            'bio' => $profile?->bio,
            'years_experience' => $profile?->years_experience,
            'rating_avg' => $profile?->rating_avg,
            'jobs_completed' => $profile?->jobs_completed,
            'service_radius_km' => $profile?->service_radius_km,
            'verification_status' => $profile?->verification_status->value,
            'services' => TradespersonServiceResource::collection($profile?->services ?? []),
            'portfolio' => PortfolioImageResource::collection($profile?->portfolioImages ?? []),
            'is_favorite' => $this->isFavoriteOf($request->user('sanctum')),
            'reviews' => ReviewResource::collection($this->whenLoaded('receivedReviews')),
        ];
    }

    private function isFavoriteOf(mixed $viewer): bool
    {
        if (! $viewer instanceof User || $viewer->role !== \App\Enums\UserRole::Client) {
            return false;
        }

        return $viewer->favoriteTradespeople()->whereKey($this->id)->exists();
    }
}
