<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\TradespersonService;
use App\Support\Pricing;
use Illuminate\Validation\ValidationException;

class BookingAmountResolver
{
    /**
     * The amount the CLIENT pays, in minor units: the professional's base
     * price plus the platform commission.
     *
     * @throws ValidationException
     */
    public function resolve(Booking $booking): int
    {
        return Pricing::total($this->resolveBase($booking));
    }

    /**
     * The professional's base price (what they receive), in minor units, from
     * their service row for the booking category.
     *
     * @throws ValidationException
     */
    public function resolveBase(Booking $booking): int
    {
        $booking->loadMissing('tradesperson.tradespersonProfile');

        $profileId = $booking->tradesperson?->tradespersonProfile?->id;

        if ($profileId === null) {
            throw ValidationException::withMessages([
                'booking' => [__('api.booking_no_tradesperson_price')],
            ]);
        }

        $service = TradespersonService::query()
            ->where('tradesperson_id', $profileId)
            ->where('category_id', $booking->category_id)
            ->first();

        if ($service === null) {
            throw ValidationException::withMessages([
                'booking' => [__('api.booking_no_service_price')],
            ]);
        }

        if ($service->base_price <= 0) {
            throw ValidationException::withMessages([
                'booking' => [__('api.booking_quote_required')],
            ]);
        }

        return $service->base_price;
    }
}
