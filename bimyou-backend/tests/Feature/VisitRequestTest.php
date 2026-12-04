<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Visit requests: the client asks for a date and time, the agent accepts or
 * declines, the client follows the answer.
 */
class VisitRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private User $client;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        $this->agent = User::factory()->agent()->create();
        $this->agent->assignRole('agent');
        $this->client = User::factory()->client()->create();
        $this->client->assignRole('client');
        $this->property = Property::factory()->create(['user_id' => $this->agent->id, 'title' => 'Villa Anfa']);
    }

    private function askForVisit(?string $at = null): int
    {
        Sanctum::actingAs($this->client);

        return $this->postJson("/api/v1/properties/{$this->property->id}/inquiries", [
            'type' => 'visit',
            'message' => 'Je souhaite visiter ce bien rapidement.',
            'preferred_at' => $at ?? now()->addDays(3)->setTime(15, 0)->toIso8601String(),
        ])->assertCreated()->json('data.id');
    }

    public function test_the_agent_accepts_and_the_client_sees_the_confirmed_visit(): void
    {
        $id = $this->askForVisit();

        // The agent is told.
        $this->assertDatabaseHas('notifications', ['user_id' => $this->agent->id, 'type' => 'property.inquiry']);

        Sanctum::actingAs($this->agent);
        $this->getJson('/api/v1/agent/property-inquiries')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'visit')
            ->assertJsonPath('data.0.status', 'new');

        $confirmed = now()->addDays(4)->setTime(10, 30)->toIso8601String();

        $this->postJson("/api/v1/agent/property-inquiries/{$id}/respond", [
            'status' => 'accepted',
            'note' => 'Rendez-vous devant la villa.',
            'scheduled_at' => $confirmed,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.response_note', 'Rendez-vous devant la villa.');

        // The client sees the answer and is notified.
        Sanctum::actingAs($this->client);
        $this->getJson('/api/v1/client/property-inquiries?type=visit')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'accepted')
            ->assertJsonPath('data.0.property.title', 'Villa Anfa')
            ->assertJsonPath('data.0.scheduled_at', now()->addDays(4)->setTime(10, 30)->toIso8601String());

        $this->assertDatabaseHas('notifications', ['user_id' => $this->client->id, 'type' => 'property.visit_accepted']);
    }

    public function test_a_declined_visit_has_no_confirmed_date(): void
    {
        $id = $this->askForVisit();

        Sanctum::actingAs($this->agent);
        $this->postJson("/api/v1/agent/property-inquiries/{$id}/respond", ['status' => 'declined', 'note' => 'Bien déjà réservé.'])
            ->assertOk()
            ->assertJsonPath('data.status', 'declined')
            ->assertJsonPath('data.scheduled_at', null);

        $this->assertDatabaseHas('notifications', ['user_id' => $this->client->id, 'type' => 'property.visit_declined']);
    }

    public function test_without_a_confirmed_date_the_requested_one_is_kept(): void
    {
        $requested = now()->addDays(2)->setTime(9, 0);
        $id = $this->askForVisit($requested->toIso8601String());

        Sanctum::actingAs($this->agent);
        $this->postJson("/api/v1/agent/property-inquiries/{$id}/respond", ['status' => 'accepted'])
            ->assertOk()
            ->assertJsonPath('data.scheduled_at', $requested->toIso8601String());
    }

    public function test_only_the_owner_can_answer_and_only_visit_requests(): void
    {
        $id = $this->askForVisit();

        $other = User::factory()->agent()->create();
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/agent/property-inquiries/{$id}/respond", ['status' => 'accepted'])->assertForbidden();

        // The client cannot answer their own request.
        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/agent/property-inquiries/{$id}/respond", ['status' => 'accepted'])->assertForbidden();

        // A simple message is not a visit.
        $message = PropertyInquiry::factory()->create(['property_id' => $this->property->id, 'type' => 'message']);
        Sanctum::actingAs($this->agent);
        $this->postJson("/api/v1/agent/property-inquiries/{$message->id}/respond", ['status' => 'accepted'])->assertStatus(422);

        $this->postJson("/api/v1/agent/property-inquiries/{$id}/respond", ['status' => 'maybe'])->assertStatus(422);
    }

    public function test_a_visit_needs_a_future_date_and_the_client_only_sees_their_own(): void
    {
        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/properties/{$this->property->id}/inquiries", [
            'type' => 'visit',
            'message' => 'Je souhaite visiter ce bien rapidement.',
        ])->assertStatus(422)->assertJsonValidationErrors(['preferred_at']);

        $this->postJson("/api/v1/properties/{$this->property->id}/inquiries", [
            'type' => 'visit',
            'message' => 'Je souhaite visiter ce bien rapidement.',
            'preferred_at' => now()->subDay()->toIso8601String(),
        ])->assertStatus(422)->assertJsonValidationErrors(['preferred_at']);

        $this->askForVisit();

        Sanctum::actingAs(User::factory()->client()->create());
        $this->getJson('/api/v1/client/property-inquiries')->assertOk()->assertJsonCount(0, 'data');
    }
}
