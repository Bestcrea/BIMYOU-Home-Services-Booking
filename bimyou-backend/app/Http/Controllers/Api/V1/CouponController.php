<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ValidateCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CouponController extends Controller
{
    public function validate(ValidateCouponRequest $request): JsonResponse
    {
        $coupon = Coupon::query()
            ->where('code', strtoupper($request->string('code')->toString()))
            ->first();

        if ($coupon === null) {
            throw ValidationException::withMessages([
                'code' => [__('api.coupon_not_found')],
            ]);
        }

        if (! $coupon->isRedeemable()) {
            throw ValidationException::withMessages([
                'code' => [$this->reasonFor($coupon)],
            ]);
        }

        $result = $coupon->applyTo($request->integer('booking_amount'));

        return response()->json([
            'data' => [
                'code' => $coupon->code,
                'original_amount' => $request->integer('booking_amount'),
                'discount' => $result['discount'],
                'amount' => $result['amount'],
            ],
        ]);
    }

    private function reasonFor(Coupon $coupon): string
    {
        if (! $coupon->is_active) {
            return __('api.coupon_inactive');
        }

        if ($coupon->ends_at !== null && $coupon->ends_at->isPast()) {
            return __('api.coupon_expired');
        }

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            return __('api.coupon_not_started');
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return __('api.coupon_fully_redeemed');
        }

        return __('api.coupon_not_applicable');
    }
}
