<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDisputeRequest;
use App\Http\Resources\DisputeResource;
use App\Models\Booking;
use App\Models\User;
use App\Services\DisputeService;
use Illuminate\Http\JsonResponse;

class BookingDisputeController extends Controller
{
    public function __construct(
        private readonly DisputeService $disputes,
    ) {}

    public function store(StoreDisputeRequest $request, Booking $booking): JsonResponse
    {
        $this->authorize('dispute', $booking);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $dispute = $this->disputes->open(
            $booking,
            $user,
            $request->string('reason')->toString(),
        );

        return (new DisputeResource($dispute))
            ->response()
            ->setStatusCode(201);
    }
}
