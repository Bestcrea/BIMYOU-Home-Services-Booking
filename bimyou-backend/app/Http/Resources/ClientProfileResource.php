<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ClientProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClientProfile
 */
class ClientProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'default_address' => $this->default_address,
            'default_city' => $this->default_city,
            'default_lat' => $this->default_lat,
            'default_lng' => $this->default_lng,
        ];
    }
}
