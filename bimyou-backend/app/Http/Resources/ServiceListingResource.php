<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TradespersonService;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A published service (mission) as a public card: cover, title, price, city.
 *
 * @mixin TradespersonService
 */
class ServiceListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->tradesperson;
        $user = $profile?->user;

        return [
            'id' => $this->id,
            'title' => $this->displayTitle(),
            'cover_url' => $this->coverUrl(),
            'price_type' => $this->price_type->value,
            'base_price' => (int) $this->base_price,
            'commission' => \App\Support\Pricing::commission((int) $this->base_price),
            'total_price' => \App\Support\Pricing::total((int) $this->base_price),
            'commission_pct' => \App\Support\Pricing::pct(),
            'city' => $this->displayCity(),
            'address' => $this->address ?: $profile?->address,
            // The card shows a short text; the detail endpoint returns it whole.
            'description' => $this->description !== null
                ? ($request->route('service') !== null ? $this->description : \Illuminate\Support\Str::limit($this->description, 160))
                : null,
            'availability' => $this->availability,
            'phone' => $this->phone ?: $user?->phone,
            'whatsapp' => $this->whatsapp ?: ($this->phone ?: $user?->phone),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => ['id' => $image->id, 'url' => $image->url()])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'category' => $this->category === null ? null : [
                'id' => $this->category->id,
                'name' => __($this->category->name),
                'slug' => $this->category->slug,
            ],
            'tradesperson' => $user === null ? null : [
                'id' => $user->id,
                'name' => $user->name,
                'avatar_url' => Uploads::url($user->avatar_path),
                'rating_avg' => $profile?->rating_avg,
                'reviews_count' => $user?->received_reviews_count,
                'jobs_completed' => $profile?->jobs_completed,
            ],
        ];
    }
}
