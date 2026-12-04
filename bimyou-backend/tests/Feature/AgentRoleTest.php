<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Third space: the real-estate agent, and the switch between spaces on one
 * single account.
 */
class AgentRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        config(['bimyou.verification.required' => false]);
        Storage::fake(config('bimyou.uploads_disk'));
    }

    /**
     * @return array<string, mixed>
     */
    private function agentPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Salma Idrissi',
            'agency_name' => 'Atlas Immobilier',
            'email' => 'salma@example.test',
            'phone' => '+212612345678',
            'whatsapp' => '+212612345678',
            'license_number' => 'AG-2026-118',
            'address' => '8 boulevard Zerktouni',
            'city' => 'Casablanca',
            'lat' => 33.5898,
            'lng' => -7.6038,
            'years_experience' => 5,
            'password' => 'password12',
            'password_confirmation' => 'password12',
        ], $override);
    }

    /**
     * @return array<string, mixed>
     */
    private function propertyPayload(array $override = []): array
    {
        return array_merge([
            'title' => 'Villa avec piscine à Anfa',
            'description' => 'Belle villa avec piscine, jardin et garage, proche des écoles.',
            'listing_type' => 'sale',
            'property_type' => 'villa',
            'price' => 450000000,
            'city' => 'Casablanca',
            'district' => 'Anfa',
            'surface_m2' => 380,
            'bedrooms' => 5,
            'bathrooms' => 4,
        ], $override);
    }

    public function test_an_agent_signs_up_and_lands_in_their_space(): void
    {
        $response = $this->postJson('/api/v1/auth/register/agent', $this->agentPayload())
            ->assertCreated()
            ->assertJsonPath('data.role', 'agent')
            ->assertJsonPath('data.agent_profile.agency_name', 'Atlas Immobilier')
            ->assertJsonPath('data.agent_profile.verification_status', 'approved')
            ->assertJsonPath('data.agent_profile.city', 'Casablanca')
            ->assertJsonPath('data.roles', ['agent']);

        $this->assertNotEmpty($response->json('token'));

        $user = User::query()->where('email', 'salma@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('agent'));
        $this->assertNull($user->tradespersonProfile);
        $this->assertNull($user->clientProfile);
    }

    public function test_agent_sign_up_is_validated(): void
    {
        $this->postJson('/api/v1/auth/register/agent', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'address', 'city', 'password']);

        $this->postJson('/api/v1/auth/register/agent', $this->agentPayload(['password_confirmation' => 'other']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password_confirmation']);

        $this->postJson('/api/v1/auth/register/agent', $this->agentPayload(['lat' => 123]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lat']);
    }

    public function test_an_agent_publishes_a_property_and_sees_only_their_own(): void
    {
        $token = $this->postJson('/api/v1/auth/register/agent', $this->agentPayload())->json('token');
        $other = User::factory()->agent()->create();
        Property::factory()->create(['user_id' => $other->id]);

        $created = $this->withToken($token)->postJson('/api/v1/agent/properties', $this->propertyPayload([
            'images' => [UploadedFile::fake()->image('front.jpg', 800, 600)],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.property_type', 'villa')
            ->assertJsonCount(1, 'data.images');

        $this->withToken($token)->getJson('/api/v1/agent/properties')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $created->json('data.id'));
    }

    public function test_a_client_cannot_publish_or_open_the_agent_space(): void
    {
        $client = User::factory()->client()->create();
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/agent/properties', $this->propertyPayload())->assertForbidden();
        $this->getJson('/api/v1/agent/profile')->assertForbidden();
    }

    public function test_the_agent_profile_can_be_read_and_updated(): void
    {
        $token = $this->postJson('/api/v1/auth/register/agent', $this->agentPayload())->json('token');

        $this->withToken($token)->putJson('/api/v1/agent/profile', [
            'agency_name' => 'Atlas Prestige',
            'whatsapp' => '+212600000000',
            'city' => 'Rabat',
        ])
            ->assertOk()
            ->assertJsonPath('data.agency_name', 'Atlas Prestige')
            ->assertJsonPath('data.city', 'Rabat');

        $this->withToken($token)->getJson('/api/v1/agent/profile')
            ->assertOk()
            ->assertJsonPath('data.whatsapp', '+212600000000');
    }

    public function test_one_account_switches_between_its_spaces_without_a_duplicate(): void
    {
        $category = ServiceCategory::factory()->create(['parent_id' => null]);
        $token = $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Karim Alaoui',
            'email' => 'karim@example.test',
            'phone' => '+212611111111',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'address' => '3 rue Atlas',
            'city' => 'Fès',
            'privacy_consent' => true,
        ])->assertCreated()->json('token');

        $this->withToken($token)->getJson('/api/v1/account/roles')
            ->assertOk()
            ->assertJsonPath('data.current', 'client')
            ->assertJsonPath('data.available', ['client'])
            ->assertJsonPath('data.can_add', ['tradesperson', 'agent']);

        // Cannot switch to a space that was never added.
        $this->withToken($token)->postJson('/api/v1/account/roles/switch', ['role' => 'agent'])
            ->assertStatus(422)->assertJsonValidationErrors(['role']);

        // Add the professional space, then the agent space: same account.
        $this->withToken($token)->postJson('/api/v1/account/roles/tradesperson', [
            'category_id' => $category->id,
            'years_experience' => 4,
            'address' => '3 rue Atlas',
            'city' => 'Fès',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'tradesperson')
            ->assertJsonPath('data.tradesperson_profile.verification_status', 'approved');

        $this->withToken($token)->postJson('/api/v1/account/roles/agent', [
            'agency_name' => 'Karim Immo',
            'address' => '3 rue Atlas',
            'city' => 'Fès',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'agent');

        $this->assertSame(1, User::query()->where('email', 'karim@example.test')->count());

        // The same space cannot be added twice.
        $this->withToken($token)->postJson('/api/v1/account/roles/agent', [
            'address' => 'x',
            'city' => 'y',
        ])->assertStatus(422);

        // Switch back to the client space: the token still works and the role changes.
        $this->withToken($token)->postJson('/api/v1/account/roles/switch', ['role' => 'client'])
            ->assertOk()
            ->assertJsonPath('data.role', 'client')
            ->assertJsonPath('data.roles', ['client', 'tradesperson', 'agent']);

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'client');

        // A client in use cannot publish; after the switch to agent they can.
        $this->withToken($token)->postJson('/api/v1/agent/properties', $this->propertyPayload())->assertForbidden();

        $this->withToken($token)->postJson('/api/v1/account/roles/switch', ['role' => 'agent'])->assertOk();
        $this->withToken($token)->postJson('/api/v1/agent/properties', $this->propertyPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', PropertyStatus::Pending->value);
    }

    public function test_admins_cannot_switch_roles(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/account/roles')->assertForbidden();
    }
}
