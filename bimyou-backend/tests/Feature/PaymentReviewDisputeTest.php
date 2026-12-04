<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PriceType;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FakePaymentGateway;
use Tests\TestCase;

class PaymentReviewDisputeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->app->bind(PaymentGatewayInterface::class, FakePaymentGateway::class);
        // The commission is ADDED on top of the professional's price: 10 000 + 10 %.
        config(['bimyou.platform_fee_pct' => 10]);
    }

    public function test_payment_capture_happy_path_with_correct_fee_math(): void
    {
        [$client, $pro, $booking] = $this->completedBooking(basePrice: 10000);

        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')
            ->assertCreated()
            ->assertJsonPath('data.amount', 11000)
            ->assertJsonPath('data.platform_fee', 1000)
            ->assertJsonPath('data.payout_amount', 10000)
            ->assertJsonPath('data.status', PaymentStatus::Captured->value)
            ->assertJsonPath('data.provider_ref', 'pi_test_'.$booking->id);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'amount' => 11000,
            'platform_fee' => 1000,
            'payout_amount' => 10000,
            'status' => PaymentStatus::Captured->value,
        ]);

        Sanctum::actingAs($pro);
        $this->getJson('/api/v1/tradesperson/earnings')
            ->assertOk()
            ->assertJsonPath('data.0.payout_amount', 10000)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_booking_exposes_amount_and_paid_review_flags(): void
    {
        [$client, , $booking] = $this->completedBooking(basePrice: 10000);
        Sanctum::actingAs($client);

        $this->getJson('/api/v1/bookings/'.$booking->id)
            ->assertOk()
            ->assertJsonPath('data.amount', 11000)
            ->assertJsonPath('data.pricing.base_price', 10000)
            ->assertJsonPath('data.pricing.commission', 1000)
            ->assertJsonPath('data.pricing.total_price', 11000)
            ->assertJsonPath('data.is_paid', false)
            ->assertJsonPath('data.has_review', false);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')->assertCreated();

        $this->getJson('/api/v1/bookings/'.$booking->id)
            ->assertOk()
            ->assertJsonPath('data.amount', 11000)
            ->assertJsonPath('data.pricing.commission', 1000)
            ->assertJsonPath('data.is_paid', true);
    }

    public function test_payment_is_rejected_for_non_completed_booking(): void
    {
        [$client, , $booking] = $this->completedBooking(basePrice: 10000);
        $booking->forceFill(['status' => BookingStatus::Accepted])->save();

        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')
            ->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_duplicate_review_is_rejected(): void
    {
        [$client, $pro, $booking] = $this->completedBooking(basePrice: 10000);

        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/review', [
            'rating' => 5,
            'comment' => 'Excellent work.',
        ])->assertCreated();

        $this->postJson('/api/v1/bookings/'.$booking->id.'/review', [
            'rating' => 4,
            'comment' => 'Trying again.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking']);

        $this->assertSame(1, Review::query()->where('booking_id', $booking->id)->count());
    }

    public function test_rating_avg_recalculates_after_a_new_review(): void
    {
        [$client, $pro, $booking] = $this->completedBooking(basePrice: 10000);
        $pro->tradespersonProfile->forceFill(['rating_avg' => 0])->save();

        $otherClient = $this->client();
        Review::factory()->create([
            'client_id' => $otherClient->id,
            'tradesperson_id' => $pro->id,
            'rating' => 4,
            'booking_id' => Booking::factory()->completed()->create([
                'client_id' => $otherClient->id,
                'tradesperson_id' => $pro->id,
                'category_id' => $booking->category_id,
            ])->id,
        ]);

        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/review', [
            'rating' => 5,
            'comment' => 'Great job.',
        ])->assertCreated();

        $this->assertSame('4.50', $pro->fresh()->tradespersonProfile?->rating_avg);

        $this->getJson('/api/v1/tradespeople/'.$pro->id.'/reviews')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_either_party_can_open_a_dispute_and_booking_becomes_disputed(): void
    {
        [$client, $pro, $booking] = $this->completedBooking(basePrice: 10000);

        Sanctum::actingAs($client);

        $this->postJson('/api/v1/bookings/'.$booking->id.'/dispute', [
            'reason' => 'Work quality issue.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.booking.status', BookingStatus::Disputed->value);

        $this->assertSame(BookingStatus::Disputed, $booking->fresh()->status);
    }

    public function test_admin_can_refund_a_captured_payment(): void
    {
        [$client, , $booking] = $this->completedBooking(basePrice: 10000);

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')->assertCreated();

        $payment = Payment::query()->where('booking_id', $booking->id)->first();
        $this->assertNotNull($payment);

        $admin = User::factory()->admin()->create();
        $admin->assignRole(UserRole::Admin->value);
        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/payments/'.$payment->id.'/refund')
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::Refunded->value);
    }

    /**
     * @return array{0: User, 1: User, 2: Booking}
     */
    private function completedBooking(int $basePrice): array
    {
        $category = ServiceCategory::factory()->create();
        $client = $this->client();
        $pro = $this->approvedPro($category, $basePrice);

        $booking = Booking::factory()->completed()->create([
            'client_id' => $client->id,
            'tradesperson_id' => $pro->id,
            'category_id' => $category->id,
        ]);

        return [$client, $pro, $booking];
    }

    public function test_the_payment_capture_endpoint_is_rate_limited(): void
    {
        [$client, , $booking] = $this->completedBooking(basePrice: 10000);

        Sanctum::actingAs($client);

        // First call captures the payment; the rest are rejected (already paid)
        // but still count against the per-user throttle.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/bookings/'.$booking->id.'/pay');
        }

        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')
            ->assertStatus(429);
    }

    private function client(): User
    {
        $user = User::factory()->client()->create();
        $user->assignRole(UserRole::Client->value);

        return $user;
    }

    private function approvedPro(ServiceCategory $category, int $basePrice): User
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole(UserRole::Tradesperson->value);

        $profile = TradespersonProfile::factory()->approved()->for($user)->create([
            'lat' => 48.8566,
            'lng' => 2.3522,
            'service_radius_km' => 20,
            'rating_avg' => 0,
        ]);

        TradespersonService::factory()->for($profile, 'tradesperson')->create([
            'category_id' => $category->id,
            'price_type' => PriceType::Fixed,
            'base_price' => $basePrice,
        ]);

        return $user;
    }
}
