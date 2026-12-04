<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SearchTradespeopleRequest;
use App\Http\Resources\ReviewResource;
use App\Http\Resources\TradespersonPublicResource;
use App\Http\Resources\TradespersonSearchResource;
use App\Models\User;
use App\Services\TradespersonDiscoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TradespersonController extends Controller
{
    public function index(
        SearchTradespeopleRequest $request,
        TradespersonDiscoveryService $discovery,
    ): AnonymousResourceCollection {
        $results = $discovery->search(
            $request->filled('category_id') ? $request->integer('category_id') : null,
            $request->filled('lat') ? (float) $request->input('lat') : null,
            $request->filled('lng') ? (float) $request->input('lng') : null,
            $request->filled('radius_km') ? (float) $request->input('radius_km') : null,
        );

        return TradespersonSearchResource::collection($results);
    }

    public function show(User $user): JsonResponse
    {
        abort_unless(
            $user->tradespersonProfile !== null,
            404,
        );

        $user->load(['tradespersonProfile.services.category', 'tradespersonProfile.portfolioImages']);

        $reviews = $user->receivedReviews()
            ->with('client')
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => (new TradespersonPublicResource($user))->resolve(),
            'reviews' => [
                'data' => ReviewResource::collection($reviews)->resolve(),
                'meta' => [
                    'current_page' => $reviews->currentPage(),
                    'last_page' => $reviews->lastPage(),
                    'per_page' => $reviews->perPage(),
                    'total' => $reviews->total(),
                ],
            ],
        ]);
    }
}
