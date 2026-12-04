<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\AgentProfile;
use App\Models\Property;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Favourites saved on the account: services, professionals, properties, agents.
 */
class FavoritesTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        $this->client = User::factory()->client()->create();
        $this->client->assignRole('client');
    }

    private function agent(string $name = 'Salma Idrissi', VerificationStatus $status = VerificationStatus::Approved): User
    {
        $user = User::factory()->agent()->create(['name' => $name]);
        AgentProfile::query()->create(['user_id' => $user->id, 'agency_name' => 'Atlas', 'city' => 'Casablanca', 'verification_status' => $status]);

        return $user;
    }

    private function service(): TradespersonService
    {
        $user = User::factory()->tradesperson()->create();
        $profile = TradespersonProfile::factory()->for($user)->create(['verification_status' => 'approved']);
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        return TradespersonService::factory()->create([
            'tradesperson_id' => $profile->id,
            'category_id' => $category->id,
            'title' => 'Peinture',
            'base_price' => 20000,
        ]);
    }

    public function test_a_client_saves_and_removes_a_property_a_service_and_an_agent(): void
    {
        Sanctum::actingAs($this->client);
        $property = Property::factory()->create();
        $service = $this->service();
        $agent = $this->agent();

        foreach ([['property', $property->id], ['service', $service->id], ['agent', $agent->id]] as [$type, $id]) {
            $this->postJson('/api/v1/favorites/toggle', ['type' => $type, 'id' => $id])
                ->assertOk()->assertJsonPath('is_favorite', true);
        }

        $this->getJson('/api/v1/favorites/ids')->assertOk()
            ->assertJsonPath('data.property', [$property->id])
            ->assertJsonPath('data.service', [$service->id])
            ->assertJsonPath('data.agent', [$agent->id]);

        $this->getJson('/api/v1/favorites')->assertOk()
            ->assertJsonCount(1, 'data.properties')
            ->assertJsonCount(1, 'data.services')
            ->assertJsonCount(1, 'data.agents')
            ->assertJsonPath('data.agents.0.agency_name', 'Atlas')
            ->assertJsonPath('data.services.0.title', 'Peinture');

        // A second tap removes it.
        $this->postJson('/api/v1/favorites/toggle', ['type' => 'property', 'id' => $property->id])
            ->assertOk()->assertJsonPath('is_favorite', false);
        $this->getJson('/api/v1/favorites/ids')->assertJsonPath('data.property', []);
    }

    public function test_professionals_are_favourites_too_and_stay_in_the_same_list(): void
    {
        Sanctum::actingAs($this->client);
        $service = $this->service();
        $proUserId = $service->tradesperson->user_id;

        $this->postJson('/api/v1/favorites/toggle', ['type' => 'professional', 'id' => $proUserId])
            ->assertOk()->assertJsonPath('is_favorite', true);

        $this->getJson('/api/v1/favorites')->assertOk()->assertJsonCount(1, 'data.professionals');
        // The older endpoint reads the same list.
        $this->getJson('/api/v1/client/favorites')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_unpublished_or_unapproved_things_cannot_be_added(): void
    {
        Sanctum::actingAs($this->client);

        $draft = Property::factory()->create(['status' => 'pending']);
        $pending = $this->agent('Pending Agent', VerificationStatus::Pending);

        $this->postJson('/api/v1/favorites/toggle', ['type' => 'property', 'id' => $draft->id])->assertNotFound();
        $this->postJson('/api/v1/favorites/toggle', ['type' => 'agent', 'id' => $pending->id])->assertNotFound();
        $this->postJson('/api/v1/favorites/toggle', ['type' => 'service', 'id' => 99999])->assertNotFound();
        $this->postJson('/api/v1/favorites/toggle', ['type' => 'car', 'id' => 1])->assertStatus(422);
    }

    public function test_favourites_are_private_and_for_clients_only(): void
    {
        $property = Property::factory()->create();

        Sanctum::actingAs($this->client);
        $this->postJson('/api/v1/favorites/toggle', ['type' => 'property', 'id' => $property->id])->assertOk();

        $stranger = User::factory()->client()->create();
        Sanctum::actingAs($stranger);
        $this->getJson('/api/v1/favorites/ids')->assertOk()->assertJsonPath('data.property', []);

        Sanctum::actingAs(User::factory()->agent()->create());
        $this->getJson('/api/v1/favorites')->assertForbidden();

        $this->getJson('/api/v1/agents')->assertOk();
    }

    public function test_the_agent_directory_only_lists_approved_agents_with_their_listings(): void
    {
        $approved = $this->agent('Approved Agent');
        $this->agent('Waiting Agent', VerificationStatus::Pending);
        Property::factory()->count(2)->create(['user_id' => $approved->id]);

        $this->getJson('/api/v1/agents')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Approved Agent')
            ->assertJsonPath('data.0.listings_count', 2);

        $this->getJson("/api/v1/agents/{$approved->id}")->assertOk()->assertJsonPath('data.city', 'Casablanca');
        $this->getJson('/api/v1/agents?city=rabat')->assertOk()->assertJsonCount(0, 'data');
    }
}
