<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Keeps our records consistent with Stripe if something happens outside the
 * normal request/response cycle (a crash after a charge, a refund issued from
 * the Stripe dashboard). Disabled (404) until STRIPE_WEBHOOK_SECRET is set.
 *
 * Every handler is idempotent: Stripe retries deliveries.
 */
class StripeWebhookController extends Controller
{
    private const TOLERANCE_SECONDS = 300;

    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $secret = (string) config('services.stripe.webhook_secret');

        abort_if($secret === '', 404);

        $payload = $request->getContent();

        if (! $this->validSignature($payload, (string) $request->header('Stripe-Signature'), $secret)) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $event = json_decode($payload, true);

        if (! is_array($event)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $object = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];

        match ($event['type'] ?? null) {
            'payment_intent.succeeded' => $this->paymentSucceeded($object),
            'charge.refunded' => $this->chargeRefunded($object),
            'payment_intent.payment_failed' => Log::info('Stripe payment failed.', ['payment_intent' => $object['id'] ?? null]),
            default => null,
        };

        return response()->json(['received' => true]);
    }

    /**
     * @param  array<string, mixed>  $intent
     */
    private function paymentSucceeded(array $intent): void
    {
        $bookingId = $intent['metadata']['booking_id'] ?? null;
        $reference = $intent['id'] ?? null;
        $amount = $intent['amount_received'] ?? $intent['amount'] ?? null;

        if (! is_scalar($bookingId) || ! is_string($reference) || ! is_int($amount)) {
            return;
        }

        $booking = Booking::query()->find((int) $bookingId);

        if ($booking === null) {
            Log::warning('Stripe payment for an unknown booking.', ['payment_intent' => $reference]);

            return;
        }

        $this->payments->recordExternalCapture($booking, $reference, $amount);
    }

    /**
     * @param  array<string, mixed>  $charge
     */
    private function chargeRefunded(array $charge): void
    {
        $reference = $charge['payment_intent'] ?? null;

        if (! is_string($reference) || ($charge['refunded'] ?? false) !== true) {
            return;
        }

        Payment::query()
            ->where('provider_ref', $reference)
            ->where('status', PaymentStatus::Captured)
            ->update(['status' => PaymentStatus::Refunded]);
    }

    private function validSignature(string $payload, string $header, string $secret): bool
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || $signatures === []) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
