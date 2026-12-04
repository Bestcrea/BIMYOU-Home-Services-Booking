<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Enums\PriceType;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentResult;
use App\Payments\StripePaymentGateway;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        config(['bimyou.platform_fee_pct' => 10]);
    }

    public function test_a_second_pay_request_does_not_charge_again(): void
    {
        $gateway = new class implements PaymentGatewayInterface
        {
            public int $captures = 0;

            public function capture(Booking $booking): PaymentResult
            {
                $this->captures++;

                return PaymentResult::success('pi_once_'.$booking->id);
            }

            public function refund(Payment $payment): PaymentResult
            {
                return PaymentResult::success('re_x');
            }
        };
        $this->app->instance(PaymentGatewayInterface::class, $gateway);

        [$client, $booking] = $this->completedBooking();
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')->assertCreated();
        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')->assertStatus(403);

        $this->assertSame(1, $gateway->captures);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_a_failed_payment_never_marks_the_booking_paid_and_can_be_retried(): void
    {
        $gateway = new class implements PaymentGatewayInterface
        {
            public bool $succeed = false;

            public function capture(Booking $booking): PaymentResult
            {
                return $this->succeed
                    ? PaymentResult::success('pi_retry_'.$booking->id)
                    : PaymentResult::failure('Your card was declined.');
            }

            public function refund(Payment $payment): PaymentResult
            {
                return PaymentResult::success('re_x');
            }
        };
        $this->app->instance(PaymentGatewayInterface::class, $gateway);

        [$client, $booking] = $this->completedBooking();
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment');

        $this->assertSame(0, Payment::query()->count());
        $this->getJson('/api/v1/bookings/'.$booking->id)->assertJsonPath('data.is_paid', false);

        $gateway->succeed = true;
        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')->assertCreated();
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_a_gateway_exception_is_a_validation_error_not_a_crash(): void
    {
        $this->app->instance(PaymentGatewayInterface::class, new class implements PaymentGatewayInterface
        {
            public function capture(Booking $booking): PaymentResult
            {
                throw new PaymentGatewayException('Stripe is not configured.');
            }

            public function refund(Payment $payment): PaymentResult
            {
                return PaymentResult::failure('n/a');
            }
        });

        [$client, $booking] = $this->completedBooking();
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')->assertUnprocessable();
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_the_stripe_gateway_refuses_live_keys(): void
    {
        config(['services.stripe.secret' => 'sk_live_'.str_repeat('x', 20)]);
        Http::fake();

        [, $booking] = $this->completedBooking();

        $this->expectException(PaymentGatewayException::class);

        try {
            app(StripePaymentGateway::class)->capture($booking);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_the_stripe_gateway_sends_an_idempotency_key_and_requires_a_succeeded_intent(): void
    {
        config(['services.stripe.secret' => 'sk_test_'.str_repeat('x', 20)]);
        Http::fake([
            'api.stripe.com/*' => Http::sequence()
                ->push(['id' => 'pi_123', 'status' => 'succeeded'], 200)
                ->push(['id' => 'pi_456', 'status' => 'requires_action'], 200),
        ]);

        [, $booking] = $this->completedBooking();

        $result = app(StripePaymentGateway::class)->capture($booking);

        $this->assertTrue($result->successful);
        $this->assertSame('pi_123', $result->providerRef);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Idempotency-Key', 'bimyou-booking-'.$booking->id.'-capture')
            && (int) $request['amount'] === 11000);

        $this->assertFalse(app(StripePaymentGateway::class)->capture($booking)->successful);
    }

    public function test_provider_errors_and_timeouts_become_failures_not_exceptions(): void
    {
        config(['services.stripe.secret' => 'sk_test_'.str_repeat('x', 20)]);
        [, $booking] = $this->completedBooking();

        Http::fake([
            'api.stripe.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'Your card was declined.']], 402)
                ->push([], 500)
                ->pushFailedConnection('timeout'),
        ]);
        $gateway = app(StripePaymentGateway::class);

        $declined = $gateway->capture($booking);
        $this->assertFalse($declined->successful);
        $this->assertSame('Your card was declined.', $declined->message);

        $this->assertFalse($gateway->capture($booking)->successful);
        $this->assertFalse($gateway->capture($booking)->successful);
    }

    public function test_the_webhook_is_disabled_without_a_secret(): void
    {
        config(['services.stripe.webhook_secret' => null]);

        $this->postJson('/api/v1/webhooks/stripe', [])->assertNotFound();
    }

    public function test_the_webhook_rejects_bad_signatures(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);

        $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => 't='.time().',v1=deadbeef',
            'CONTENT_TYPE' => 'application/json',
        ], '{"type":"payment_intent.succeeded"}')->assertStatus(400);

        $this->postJson('/api/v1/webhooks/stripe', [])->assertStatus(400);
    }

    public function test_the_webhook_records_a_missing_payment_once(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [, $booking] = $this->completedBooking();

        $payload = json_encode([
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => [
                'id' => 'pi_recovered',
                'amount' => 11000,
                'amount_received' => 11000,
                'metadata' => ['booking_id' => (string) $booking->id],
            ]],
        ], JSON_THROW_ON_ERROR);

        $this->signedWebhook($payload)->assertOk();
        $this->signedWebhook($payload)->assertOk();

        $this->assertSame(1, Payment::query()->count());
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'provider_ref' => 'pi_recovered',
            'amount' => 11000,
            'platform_fee' => 1000,
            'status' => PaymentStatus::Captured->value,
        ]);
    }

    public function test_the_webhook_marks_dashboard_refunds(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        [, $booking] = $this->completedBooking();
        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'provider_ref' => 'pi_refunded',
            'status' => PaymentStatus::Captured,
        ]);

        $payload = json_encode([
            'type' => 'charge.refunded',
            'data' => ['object' => ['payment_intent' => 'pi_refunded', 'refunded' => true]],
        ], JSON_THROW_ON_ERROR);

        $this->signedWebhook($payload)->assertOk();

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
    }

    private function signedWebhook(string $payload): TestResponse
    {
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

        return $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    /**
     * @return array{0: User, 1: Booking}
     */
    private function completedBooking(): array
    {
        $category = ServiceCategory::factory()->create();

        $client = User::factory()->client()->create();
        $client->assignRole(UserRole::Client->value);

        $pro = User::factory()->tradesperson()->create();
        $pro->assignRole(UserRole::Tradesperson->value);
        $profile = TradespersonProfile::factory()->approved()->for($pro)->create();
        TradespersonService::factory()->for($profile, 'tradesperson')->create([
            'category_id' => $category->id,
            'price_type' => PriceType::Fixed,
            'base_price' => 10000,
        ]);

        $booking = Booking::factory()->completed()->create([
            'client_id' => $client->id,
            'tradesperson_id' => $pro->id,
            'category_id' => $category->id,
        ]);

        return [$client, $booking];
    }
}
