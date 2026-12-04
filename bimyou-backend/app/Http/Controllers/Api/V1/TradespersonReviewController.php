<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class TradespersonReviewController extends Controller
{
    public function index(User $user): JsonResponse
    {
        abort_unless(
            $user->tradespersonProfile !== null,
            404,
        );

        $reviews = $user->receivedReviews()
            ->with('client')
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => ReviewResource::collection($reviews)->resolve(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
            ],
        ]);
    }
}
