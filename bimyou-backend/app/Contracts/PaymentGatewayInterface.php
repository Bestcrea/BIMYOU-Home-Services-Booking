<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Booking;
use App\Models\Payment;
use App\Payments\PaymentResult;

interface PaymentGatewayInterface
{
    public function capture(Booking $booking): PaymentResult;

    public function refund(Payment $payment): PaymentResult;
}
