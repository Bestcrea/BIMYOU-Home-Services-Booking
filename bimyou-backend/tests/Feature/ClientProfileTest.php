<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function client(): User
    {
        $user = User::factory()->create([
            'role' => UserRole::Client,
            'status' => UserStatus::Active,
        ]);
        $user->assignRole(UserRole::Client->value);
        $user->clientProfile()->create([]);

        return $user->fresh();
    }

    public function test_a_client_can_view_and_update_their_own_profile(): void
    {
        $client = $this->client();
        Sanctum::actingAs($client);

        $this->getJson('/api/v1/client/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $client->clientProfile->id)
            ->assertJsonPath('data.default_address', null);

        $this->putJson('/api/v1/client/profile', [
            'default_address' => '12 Rue des Lilas, Casablanca',
            'default_lat' => 33.5731,
            'default_lng' => -7.5898,
        ])
            ->assertOk()
            ->assertJsonPath('data.default_address', '12 Rue des Lilas, Casablanca');

        $this->assertDatabaseHas('client_profiles', [
            'user_id' => $client->id,
            'default_address' => '12 Rue des Lilas, Casablanca',
        ]);
    }

    public function test_a_tradesperson_has_no_client_profile_to_manage(): void
    {
        $pro = User::factory()->create([
            'role' => UserRole::Tradesperson,
            'status' => UserStatus::Active,
        ]);
        $pro->assignRole(UserRole::Tradesperson->value);

        Sanctum::actingAs($pro);

        $this->getJson('/api/v1/client/profile')->assertNotFound();
    }

    public function test_a_client_cannot_send_an_empty_update_and_it_is_a_noop(): void
    {
        $client = $this->client();
        Sanctum::actingAs($client);

        $this->putJson('/api/v1/client/profile', [])
            ->assertOk()
            ->assertJsonPath('data.default_address', null);
    }
}
