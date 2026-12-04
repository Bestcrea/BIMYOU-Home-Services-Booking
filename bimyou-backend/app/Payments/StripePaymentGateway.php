<?php

declare(strict_types=1);

namespace App\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\BookingAmountResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class StripePaymentGateway implements PaymentGatewayInterface
{
    private const API = 'https://api.stripe.com/v1';

    public function __construct(
        private readonly BookingAmountResolver $amountResolver,
    ) {}

    public function capture(Booking $booking): PaymentResult
    {
        $secret = $this->secret();

        // The server-side flow below confirms with Stripe's *test* payment method
        // (pm_card_visa). It must never run against live keys: a real client
        // payment needs a client-side PaymentIntent confirmation (Stripe SDK in
        // the Flutter app), which requires the owner's live Stripe account.
        if (str_starts_with($secret, 'sk_live_') || str_starts_with($secret, 'rk_live_')) {
            throw new PaymentGatewayException(
                __('api.payment_live_disabled'),
            );
        }

        $amount = $this->amountResolver->resolve($booking);
        $currency = strtolower((string) config('services.stripe.currency', 'eur'));

        // The idempotency key is per booking: a booking is paid at most once, so a
        // retry after a timeout returns the original PaymentIntent instead of
        // charging a second time.
        $response = $this->post($secret, '/payment_intents', [
            'amount' => $amount,
            'currency' => $currency,
            'capture_method' => 'automatic',
            'confirm' => 'true',
            'payment_method' => 'pm_card_visa',
            'metadata[booking_id]' => $booking->id,
        ], 'bimyou-booking-'.$booking->id.'-capture');

        if (! $response instanceof Response) {
            return PaymentResult::failure(__('api.payment_provider_unreachable_capture'));
        }

        if ($response->failed()) {
            return PaymentResult::failure($response->json('error.message') ?? __('api.payment_provider_capture_error'));
        }

        $providerRef = $response->json('id');

        if (! is_string($providerRef) || $providerRef === '') {
            return PaymentResult::failure(__('api.payment_invalid_reference'));
        }

        // A PaymentIntent can come back HTTP 200 without having succeeded.
        if ($response->json('status') !== 'succeeded') {
            return PaymentResult::failure(__('api.payment_not_completed'));
        }

        return PaymentResult::success($providerRef);
    }

    public function refund(Payment $payment): PaymentResult
    {
        $secret = $this->secret();

        if ($payment->provider_ref === null) {
            return PaymentResult::failure(__('api.payment_no_reference'));
        }

        $response = $this->post($secret, '/refunds', [
            'payment_intent' => $payment->provider_ref,
        ], 'bimyou-payment-'.$payment->id.'-refund');

        if (! $response instanceof Response) {
            return PaymentResult::failure(__('api.payment_provider_unreachable_refund'));
        }

        if ($response->failed()) {
            return PaymentResult::failure($response->json('error.message') ?? __('api.payment_provider_refund_error'));
        }

        $providerRef = $response->json('id');

        if (! is_string($providerRef) || $providerRef === '') {
            return PaymentResult::failure(__('api.payment_invalid_refund_reference'));
        }

        return PaymentResult::success($providerRef);
    }

    private function secret(): string
    {
        $secret = config('services.stripe.secret');

        if (blank($secret)) {
            throw new PaymentGatewayException(
                'Stripe is not configured. Set STRIPE_SECRET in your environment.',
            );
        }

        return (string) $secret;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function post(string $secret, string $path, array $data, string $idempotencyKey): ?Response
    {
        try {
            return Http::withToken($secret)
                ->withHeaders(['Idempotency-Key' => $idempotencyKey])
                ->timeout(20)
                ->asForm()
                ->post(self::API.$path, $data);
        } catch (ConnectionException) {
            return null;
        }
    }
}
