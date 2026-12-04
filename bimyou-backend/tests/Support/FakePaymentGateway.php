<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\PaymentResult;

class FakePaymentGateway implements PaymentGatewayInterface
{
    public function capture(Booking $booking): PaymentResult
    {
        return PaymentResult::success('pi_test_'.$booking->id);
    }

    public function refund(Payment $payment): PaymentResult
    {
        return PaymentResult::success('re_test_'.$payment->id);
    }
}
