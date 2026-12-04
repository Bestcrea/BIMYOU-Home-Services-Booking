<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
use App\Payments\PaymentGatewayException;
use App\Support\Pricing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly BookingAmountResolver $amountResolver,
    ) {}

    /**
     * @return array{amount: int, platform_fee: int, payout_amount: int}
     */
    public function calculateFees(Booking $booking): array
    {
        $base = $this->amountResolver->resolveBase($booking);
        $breakdown = Pricing::breakdown($base);

        return [
            'amount' => $breakdown['total_price'],
            'platform_fee' => $breakdown['commission'],
            'payout_amount' => $base,
        ];
    }

    public function capture(Booking $booking): Payment
    {
        // Serialise concurrent pay taps: the second request waits for the row
        // lock, then sees the payment created by the first and is rejected.
        return DB::transaction(function () use ($booking): Payment {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            return $this->captureLocked($locked);
        });
    }

    private function captureLocked(Booking $booking): Payment
    {
        if ($booking->payment()->exists()) {
            throw ValidationException::withMessages([
                'booking' => [__('api.booking_already_paid')],
            ]);
        }

        // Defence in depth: the policy already requires a completed booking.
        if ($booking->status !== BookingStatus::Completed) {
            throw ValidationException::withMessages([
                'booking' => [__('api.booking_not_completed')],
            ]);
        }

        $fees = $this->calculateFees($booking);

        try {
            $result = $this->gateway->capture($booking);
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages([
                'payment' => [$exception->getMessage()],
            ]);
        }

        if (! $result->successful) {
            throw ValidationException::withMessages([
                'payment' => [$result->message ?? __('api.payment_capture_failed')],
            ]);
        }

        try {
            $payment = $this->record($booking, $fees['amount'], (string) $result->providerRef);
        } catch (Throwable $e) {
            // The customer has been charged but we could not save it. The Stripe
            // webhook (payment_intent.succeeded) re-creates the record; this line
            // is the alert to look at.
            Log::critical('Payment captured at the provider but not recorded.', [
                'booking_id' => $booking->id,
                'provider_ref' => $result->providerRef,
            ]);

            throw $e;
        }

        $this->notifyCaptured($booking, $payment);

        return $payment;
    }

    /**
     * Records a capture that happened at the provider but was never saved here
     * (used by the Stripe webhook). Idempotent: an already-paid booking is left alone.
     */
    public function recordExternalCapture(Booking $booking, string $providerRef, int $amount): ?Payment
    {
        return DB::transaction(function () use ($booking, $providerRef, $amount): ?Payment {
            $locked = Booking::query()->lockForUpdate()->find($booking->id);

            if ($locked === null || $locked->payment()->exists()) {
                return null;
            }

            $payment = $this->record($locked, $amount, $providerRef);
            $this->notifyCaptured($locked, $payment);

            return $payment;
        });
    }

    private function record(Booking $booking, int $amount, string $providerRef): Payment
    {
        // $amount is what the client paid (base + commission): split it back.
        $payout = Pricing::baseFromTotal($amount);

        return Payment::query()->create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'platform_fee' => $amount - $payout,
            'payout_amount' => $payout,
            'status' => PaymentStatus::Captured,
            'provider' => 'stripe',
            'provider_ref' => $providerRef,
            'paid_at' => now(),
        ]);
    }

    private function notifyCaptured(Booking $booking, Payment $payment): void
    {
        foreach (array_filter([$booking->client_id, $booking->tradesperson_id]) as $userId) {
            Notification::query()->create([
                'user_id' => $userId,
                'type' => 'payment.captured',
                'payload' => [
                    'booking_id' => $booking->id,
                    'payment_id' => $payment->id,
                    'amount' => $payment->amount,
                ],
            ]);
        }
    }

    public function refund(Payment $payment): Payment
    {
        if ($payment->status === PaymentStatus::Refunded) {
            throw ValidationException::withMessages([
                'payment' => [__('api.payment_already_refunded')],
            ]);
        }

        if ($payment->status !== PaymentStatus::Captured) {
            throw ValidationException::withMessages([
                'payment' => [__('api.payment_not_captured')],
            ]);
        }

        try {
            $result = $this->gateway->refund($payment);
        } catch (PaymentGatewayException $exception) {
            throw ValidationException::withMessages([
                'payment' => [$exception->getMessage()],
            ]);
        }

        if (! $result->successful) {
            throw ValidationException::withMessages([
                'payment' => [$result->message ?? __('api.payment_refund_failed')],
            ]);
        }

        $payment->forceFill(['status' => PaymentStatus::Refunded])->save();

        return $payment->fresh();
    }
}
