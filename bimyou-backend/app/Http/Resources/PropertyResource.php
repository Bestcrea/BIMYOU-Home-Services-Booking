<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Property;
use App\Support\PublicSite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public view of a property. Private details (exact address, moderation notes,
 * views) are only included for the owner. Contact details of the owner are
 * never exposed: visitors write through the inquiry endpoint.
 *
 * @mixin Property
 */
class PropertyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user('sanctum');
        $isOwner = $viewer !== null && $viewer->id === $this->user_id;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'listing_type' => $this->listing_type->value,
            'property_type' => $this->property_type->value,
            'status' => $this->status->value,
            'price' => $this->price_minor,
            'currency' => PublicSite::currency(),
            'price_period' => $this->listing_type->value === 'rent' ? 'month' : null,
            'city' => $this->city,
            'district' => $this->district,
            'lat' => $this->lat !== null ? (float) $this->lat : null,
            'lng' => $this->lng !== null ? (float) $this->lng : null,
            'surface_m2' => $this->surface_m2,
            'land_area_m2' => $this->land_area_m2,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'floor' => $this->floor,
            'year_built' => $this->year_built,
            'living_area_m2' => $this->living_area_m2,
            'living_rooms' => $this->living_rooms,
            'floors_total' => $this->floors_total,
            'parking_spaces' => $this->parking_spaces,
            'condition' => $this->condition,
            'available_from' => $this->available_from?->toDateString(),
            'land_use' => $this->land_use,
            'frontage_m' => $this->frontage_m,
            'road_access' => $this->road_access,
            'urban_info' => $this->urban_info,
            'amenities' => array_map(fn ($amenity) => $amenity->value, $this->amenityList()),
            'is_featured' => $this->is_featured,
            'cover_url' => $this->whenLoaded('images', fn () => $this->images->first()?->url()),
            'images' => PropertyImageResource::collection($this->whenLoaded('images')),
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id,
                'name' => PublicSite::shortName($this->owner->name),
            ]),
            // How to reach the agent: phone and WhatsApp are shown on the card
            // and the detail page (the in-app messages and the visit request
            // are the other ways to reach them).
            'contact' => $this->whenLoaded('owner', fn () => [
                'name' => $this->owner->name,
                'agency_name' => $this->owner->agentProfile?->agency_name,
                'phone' => $this->owner->phone,
                'whatsapp' => $this->owner->agentProfile?->whatsapp ?? $this->owner->phone,
                'is_agent' => $this->owner->isAgent() || $this->owner->agentProfile !== null,
                'avatar_url' => \App\Support\Uploads::url($this->owner->avatar_path),
            ]),
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            $this->mergeWhen($isOwner, fn () => [
                'address' => $this->address,
                'rejection_reason' => $this->rejection_reason,
                'views_count' => $this->views_count,
                'inquiries_count' => $this->whenCounted('inquiries'),
            ]),
        ];
    }
}
