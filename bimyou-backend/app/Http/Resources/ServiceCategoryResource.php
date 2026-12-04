<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ServiceCategory
 */
class ServiceCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // Names are stored in English; the JSON language files translate them
            // to the Accept-Language of the request (ar / fr / en).
            'name' => __($this->name),
            'slug' => $this->slug,
            'icon' => $this->icon,
            'parent_id' => $this->parent_id,
            'children' => ServiceCategoryResource::collection($this->whenLoaded('children')),
        ];
    }
}
