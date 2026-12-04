<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function refund(Payment $payment): JsonResponse
    {
        $this->authorize('refund', $payment);

        $payment = $this->payments->refund($payment);

        return (new PaymentResource($payment->load('booking')))->response();
    }
}
