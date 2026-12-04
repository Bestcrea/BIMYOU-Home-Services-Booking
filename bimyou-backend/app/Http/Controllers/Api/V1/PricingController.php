<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Pricing;
use App\Support\PublicSite;
use Illuminate\Http\JsonResponse;

/**
 * Public pricing rules, so the apps preview the same numbers as the server.
 */
class PricingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'data' => [
                'commission_pct' => Pricing::pct(),
                'real_estate_commission_pct' => Pricing::realEstatePct(),
                'currency' => PublicSite::currency(),
                'example' => Pricing::breakdown(10000),
            ],
        ]);
    }
}
