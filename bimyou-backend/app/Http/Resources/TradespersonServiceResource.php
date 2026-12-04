<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TradespersonService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TradespersonService
 */
class TradespersonServiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'cover_url' => \App\Support\Uploads::url($this->cover_path) ?? ($this->relationLoaded('images') ? $this->images->first()?->url() : null),
            'price_type' => $this->price_type->value,
            'is_active' => (bool) $this->is_active,
            'base_price' => $this->base_price,
            // Commission added on top of the base price (see App\Support\Pricing).
            'commission' => \App\Support\Pricing::commission((int) $this->base_price),
            'total_price' => \App\Support\Pricing::total((int) $this->base_price),
            'commission_pct' => \App\Support\Pricing::pct(),
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'availability' => $this->availability,
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => ['id' => $image->id, 'url' => $image->url()])->values()),
            'category' => new ServiceCategoryResource($this->whenLoaded('category')),
        ];
    }
}
