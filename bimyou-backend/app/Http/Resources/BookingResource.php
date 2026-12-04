<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Booking;
use App\Services\BookingAmountResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Validation\ValidationException;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'description' => $this->description,
            'address' => $this->address,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            // Server-side truth so the apps never have to guess (they used to
            // track "paid"/"reviewed" locally per session).
            'is_paid' => $this->relationLoaded('payment') ? $this->payment !== null : null,
            'has_review' => $this->relationLoaded('review') ? $this->review !== null : null,
            // Chargeable amount in minor units; only computed for single-booking
            // responses (null when no price is configured / quote required).
            'amount' => $this->when($request->route('booking') !== null, fn () => $this->amount()),
            // Base price, commission and total, for the same single-booking responses.
            'pricing' => $this->when($request->route('booking') !== null, fn () => $this->pricing()),
            'category' => new ServiceCategoryResource($this->whenLoaded('category')),
            'client' => new UserResource($this->whenLoaded('client')),
            'tradesperson' => new UserResource($this->whenLoaded('tradesperson')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{base_price: int, commission: int, total_price: int, commission_pct: float}|null
     */
    private function pricing(): ?array
    {
        if ($this->relationLoaded('payment') && $this->payment !== null) {
            return [
                'base_price' => (int) $this->payment->payout_amount,
                'commission' => (int) $this->payment->platform_fee,
                'total_price' => (int) $this->payment->amount,
                'commission_pct' => \App\Support\Pricing::pct(),
            ];
        }

        try {
            return \App\Support\Pricing::breakdown(app(BookingAmountResolver::class)->resolveBase($this->resource));
        } catch (ValidationException) {
            return null;
        }
    }

    private function amount(): ?int
    {
        if ($this->relationLoaded('payment') && $this->payment !== null) {
            return $this->payment->amount;
        }

        try {
            return app(BookingAmountResolver::class)->resolve($this->resource);
        } catch (ValidationException) {
            return null;
        }
    }
}
