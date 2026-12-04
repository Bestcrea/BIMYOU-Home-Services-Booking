<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Booking;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;

class BookingReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviews,
    ) {}

    public function store(StoreReviewRequest $request, Booking $booking): JsonResponse
    {
        $this->authorize('review', $booking);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $review = $this->reviews->create(
            $booking,
            $user,
            $request->integer('rating'),
            $request->input('comment'),
        );

        return (new ReviewResource($review))
            ->response()
            ->setStatusCode(201);
    }
}
