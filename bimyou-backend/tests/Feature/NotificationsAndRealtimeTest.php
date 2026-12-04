<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\PriceType;
use App\Enums\UserRole;
use App\Events\BookingStatusUpdated;
use App\Events\MessageSent;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FakePaymentGateway;
use Tests\TestCase;

class NotificationsAndRealtimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->app->bind(PaymentGatewayInterface::class, FakePaymentGateway::class);
    }

    public function test_index_only_returns_the_authenticated_users_notifications_newest_first(): void
    {
        $me = $this->client();
        $someoneElse = $this->client();

        $older = Notification::factory()->for($me)->create(['created_at' => now()->subDay()]);
        $newer = Notification::factory()->for($me)->create(['created_at' => now()]);
        Notification::factory()->for($someoneElse)->create();

        Sanctum::actingAs($me);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_marking_a_notification_read_is_idempotent(): void
    {
        $me = $this->client();
        $notification = Notification::factory()->for($me)->unread()->create();

        Sanctum::actingAs($me);

        $this->postJson('/api/v1/notifications/'.$notification->id.'/read')
            ->assertOk()
            ->assertJsonPath('data.id', $notification->id);

        $this->assertNotNull($notification->fresh()->read_at);
        $firstReadAt = $notification->fresh()->read_at;

        // Calling it again must not error and must not move read_at.
        $this->postJson('/api/v1/notifications/'.$notification->id.'/read')
            ->assertOk();

        $this->assertTrue($firstReadAt->equalTo($notification->fresh()->read_at));
    }

    public function test_a_user_cannot_mark_another_users_notification_as_read(): void
    {
        $me = $this->client();
        $owner = $this->client();
        $notification = Notification::factory()->for($owner)->unread()->create();

        Sanctum::actingAs($me);

        $this->postJson('/api/v1/notifications/'.$notification->id.'/read')
            ->assertForbidden();
    }

    public function test_booking_status_change_broadcasts_and_creates_a_database_notification(): void
    {
        Event::fake([BookingStatusUpdated::class]);

        $client = $this->client();
        $pro = $this->approvedPro();
        $booking = Booking::factory()->create([
            'client_id' => $client->id,
            'tradesperson_id' => $pro->id,
            'status' => BookingStatus::Pending,
        ]);

        Sanctum::actingAs($pro);
        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'accepted'])
            ->assertOk();

        Event::assertDispatched(BookingStatusUpdated::class, fn (BookingStatusUpdated $event): bool => $event->booking->id === $booking->id);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $client->id,
            'type' => 'booking.status_changed',
        ]);
    }

    public function test_sending_a_message_broadcasts_and_notifies_the_other_party(): void
    {
        Event::fake([MessageSent::class]);

        $client = $this->client();
        $pro = $this->approvedPro();
        $booking = Booking::factory()->create([
            'client_id' => $client->id,
            'tradesperson_id' => $pro->id,
            'status' => BookingStatus::Accepted,
        ]);

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/messages', ['body' => 'On my way.'])
            ->assertCreated();

        Event::assertDispatched(MessageSent::class, fn (MessageSent $event): bool => $event->message->booking_id === $booking->id);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $pro->id,
            'type' => 'message.new',
        ]);
    }

    public function test_payment_capture_notifies_client_and_tradesperson(): void
    {
        $client = $this->client();
        $pro = $this->approvedPro();
        $category = ServiceCategory::factory()->create();

        $pro->tradespersonProfile->services()->create([
            'category_id' => $category->id,
            'price_type' => PriceType::Fixed,
            'base_price' => 10000,
        ]);

        $booking = Booking::factory()->create([
            'client_id' => $client->id,
            'tradesperson_id' => $pro->id,
            'category_id' => $category->id,
            'status' => BookingStatus::Completed,
        ]);

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/pay')->assertCreated();

        $this->assertDatabaseHas('notifications', ['user_id' => $client->id, 'type' => 'payment.captured']);
        $this->assertDatabaseHas('notifications', ['user_id' => $pro->id, 'type' => 'payment.captured']);
    }

    private function client(): User
    {
        $user = User::factory()->client()->create();
        $user->assignRole(UserRole::Client->value);

        return $user;
    }

    private function approvedPro(): User
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole(UserRole::Tradesperson->value);
        TradespersonProfile::factory()->approved()->for($user)->create([
            'lat' => 48.8566,
            'lng' => 2.3522,
            'service_radius_km' => 20,
        ]);

        return $user;
    }
}
