<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PropertyInquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An inquiry as the owner of the property sees it (includes the sender's contact details).
 *
 * @mixin PropertyInquiry
 */
class PropertyInquiryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            // The signed-in client who wrote it (null for a guest): lets the agent answer in the in-app chat.
            'user_id' => $this->user_id,
            'property_title' => $this->whenLoaded('property', fn () => $this->property->title),
            'type' => $this->type->value,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'message' => $this->message,
            'preferred_at' => $this->preferred_at?->toIso8601String(),
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'response_note' => $this->response_note,
            'responded_at' => $this->responded_at?->toIso8601String(),
            'property' => $this->whenLoaded('property', fn () => [
                'id' => $this->property->id,
                'title' => $this->property->title,
                'city' => $this->property->city,
                'cover_url' => $this->property->relationLoaded('images') ? $this->property->images->first()?->url() : null,
            ]),
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
