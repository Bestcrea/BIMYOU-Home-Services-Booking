<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dispute;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Dispute
 */
class DisputeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'raised_by' => $this->raised_by,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'resolved_by_admin_id' => $this->resolved_by_admin_id,
            'resolution_notes' => $this->resolution_notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'booking' => new BookingResource($this->whenLoaded('booking')),
            'raised_by_user' => new UserResource($this->whenLoaded('raisedBy')),
        ];
    }
}
