<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class BookingPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function store(Booking $booking): JsonResponse
    {
        $this->authorize('pay', $booking);

        $payment = $this->payments->capture($booking);

        return (new PaymentResource($payment->load('booking')))
            ->response()
            ->setStatusCode(201);
    }
}
