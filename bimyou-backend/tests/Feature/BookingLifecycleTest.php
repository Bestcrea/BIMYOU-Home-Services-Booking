<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Message;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_client_can_create_a_pending_booking_and_lists_it(): void
    {
        $category = ServiceCategory::factory()->create();
        $client = $this->client();
        $pro = $this->approvedPro();
        TradespersonService::factory()->create([
            'tradesperson_id' => $pro->tradespersonProfile->id,
            'category_id' => $category->id,
        ]);

        Sanctum::actingAs($client);

        $create = $this->postJson('/api/v1/bookings', [
            'category_id' => $category->id,
            'description' => 'Leaking tap in the kitchen.',
            'address' => '12 Rue de Rivoli, Paris',
            'lat' => 48.8566,
            'lng' => 2.3522,
            'scheduled_at' => now()->addDay()->toIso8601String(),
            'tradesperson_id' => $pro->id,
        ]);

        $create
            ->assertCreated()
            ->assertJsonPath('data.status', BookingStatus::Pending->value)
            ->assertJsonPath('data.client.id', $client->id)
            ->assertJsonPath('data.tradesperson.id', $pro->id);

        $this->getJson('/api/v1/client/bookings?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        Sanctum::actingAs($pro);
        $this->getJson('/api/v1/tradesperson/jobs')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_booking_is_rejected_when_the_pro_does_not_offer_the_category(): void
    {
        $category = ServiceCategory::factory()->create();
        $pro = $this->approvedPro();

        Sanctum::actingAs($this->client());

        $this->postJson('/api/v1/bookings', [
            'category_id' => $category->id,
            'description' => 'Pro has no service for this category.',
            'address' => '12 Rue de Rivoli, Paris',
            'lat' => 48.8566,
            'lng' => 2.3522,
            'scheduled_at' => now()->addDay()->toIso8601String(),
            'tradesperson_id' => $pro->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tradesperson_id');
    }

    public function test_tradesperson_cannot_create_a_booking(): void
    {
        $category = ServiceCategory::factory()->create();
        Sanctum::actingAs($this->approvedPro());

        $this->postJson('/api/v1/bookings', [
            'category_id' => $category->id,
            'description' => 'Should fail.',
            'address' => '1 Rue Test',
            'lat' => 48.85,
            'lng' => 2.35,
            'scheduled_at' => now()->addDay()->toIso8601String(),
        ])->assertForbidden();
    }

    public function test_booking_status_state_machine_allows_legal_transitions_and_rejects_illegal_ones(): void
    {
        $client = $this->client();
        $pro = $this->approvedPro();
        $booking = $this->booking($client, $pro, BookingStatus::Pending);

        Sanctum::actingAs($pro);
        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'in_progress'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Cannot transition a booking from pending to in_progress.');

        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'completed'])
            ->assertUnprocessable();

        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'accepted'])
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Accepted->value);

        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'completed'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Cannot transition a booking from accepted to completed.');

        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::InProgress->value);

        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'cancelled'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Cannot transition a booking from in_progress to cancelled.');

        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Completed->value);

        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'pending'])
            ->assertUnprocessable();
    }

    public function test_client_or_pro_can_cancel_from_pending_or_accepted(): void
    {
        $client = $this->client();
        $pro = $this->approvedPro();
        $pending = $this->booking($client, $pro, BookingStatus::Pending);

        Sanctum::actingAs($client);
        $this->putJson('/api/v1/bookings/'.$pending->id.'/status', ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Cancelled->value);

        $accepted = $this->booking($client, $pro, BookingStatus::Accepted);
        Sanctum::actingAs($pro);
        $this->putJson('/api/v1/bookings/'.$accepted->id.'/status', ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', BookingStatus::Cancelled->value);
    }

    public function test_client_cannot_accept_a_booking(): void
    {
        $client = $this->client();
        $pro = $this->approvedPro();
        $booking = $this->booking($client, $pro, BookingStatus::Pending);

        Sanctum::actingAs($client);
        $this->putJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'accepted'])
            ->assertForbidden();
    }

    public function test_third_party_cannot_view_booking_or_messages(): void
    {
        $client = $this->client();
        $pro = $this->approvedPro();
        $stranger = $this->client();
        $booking = $this->booking($client, $pro, BookingStatus::Accepted);

        Message::factory()->create([
            'booking_id' => $booking->id,
            'sender_id' => $client->id,
            'body' => 'See you Thursday.',
        ]);

        Sanctum::actingAs($stranger);

        $this->getJson('/api/v1/bookings/'.$booking->id)->assertForbidden();
        $this->getJson('/api/v1/bookings/'.$booking->id.'/messages')->assertForbidden();
        $this->postJson('/api/v1/bookings/'.$booking->id.'/messages', [
            'body' => 'I should not be able to post this.',
        ])->assertForbidden();
    }

    public function test_parties_can_list_and_post_messages(): void
    {
        $client = $this->client();
        $pro = $this->approvedPro();
        $booking = $this->booking($client, $pro, BookingStatus::Accepted);

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/messages', [
            'body' => 'Can you come at 14:00?',
        ])
            ->assertCreated()
            ->assertJsonPath('data.body', 'Can you come at 14:00?');

        Sanctum::actingAs($pro);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/messages', [
            'body' => 'Yes, see you then.',
        ])->assertCreated();

        $this->getJson('/api/v1/bookings/'.$booking->id.'/messages')
            ->assertOk()
            ->assertJsonCount(2, 'data');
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

    private function booking(User $client, User $pro, BookingStatus $status): Booking
    {
        return Booking::factory()->create([
            'client_id' => $client->id,
            'tradesperson_id' => $pro->id,
            'status' => $status,
        ]);
    }
}
