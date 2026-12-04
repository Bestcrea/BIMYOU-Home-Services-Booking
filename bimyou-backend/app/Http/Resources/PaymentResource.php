<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'amount' => $this->amount,
            'platform_fee' => $this->platform_fee,
            'payout_amount' => $this->payout_amount,
            'status' => $this->status->value,
            'provider' => $this->provider,
            'provider_ref' => $this->provider_ref,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'booking' => new BookingResource($this->whenLoaded('booking')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
