<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * What an agent publishes: fields that depend on the type of property, listings
 * that go online at once, the deal being closed, contact details for clients.
 */
class AgentPropertyTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        config(['bimyou.verification.required' => false, 'bimyou.properties.auto_publish' => true]);
        Storage::fake(config('bimyou.uploads_disk'));

        $this->token = $this->postJson('/api/v1/auth/register/agent', [
            'name' => 'Salma Idrissi',
            'agency_name' => 'Atlas Immobilier',
            'email' => 'salma@example.test',
            'phone' => '+212612345678',
            'whatsapp' => '+212699999999',
            'address' => '8 boulevard Zerktouni',
            'city' => 'Casablanca',
            'password' => 'password12',
            'password_confirmation' => 'password12',
        ])->assertCreated()->json('token');
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function apartment(array $extra = []): array
    {
        return array_merge([
            'title' => 'Appartement lumineux au Maarif',
            'description' => 'Appartement de trois chambres avec balcon, proche des commerces et du tram.',
            'listing_type' => 'sale',
            'property_type' => 'apartment',
            'price' => 150000000,
            'city' => 'Casablanca',
            'district' => 'Maarif',
            'surface_m2' => 140,
            'living_area_m2' => 120,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'living_rooms' => 1,
            'floor' => 4,
            'floors_total' => 8,
            'parking_spaces' => 1,
            'condition' => 'good',
            'available_from' => '2027-01-15',
            'amenities' => ['parking', 'elevator', 'furnished'],
            // Land-only fields sent by mistake are ignored for a building.
            'land_use' => 'constructible',
            'frontage_m' => 20,
        ], $extra);
    }

    public function test_an_apartment_keeps_its_building_fields_and_drops_the_land_ones(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/v1/agent/properties', $this->apartment())
            ->assertCreated()
            ->assertJsonPath('data.living_area_m2', 120)
            ->assertJsonPath('data.living_rooms', 1)
            ->assertJsonPath('data.floors_total', 8)
            ->assertJsonPath('data.parking_spaces', 1)
            ->assertJsonPath('data.condition', 'good')
            ->assertJsonPath('data.available_from', '2027-01-15')
            ->assertJsonPath('data.land_use', null)
            ->assertJsonPath('data.frontage_m', null);

        $this->assertContains('furnished', $response->json('data.amenities'));
    }

    public function test_a_land_keeps_its_land_fields_and_drops_the_building_ones(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/agent/properties', [
            'title' => 'Terrain constructible à Bouskoura',
            'description' => 'Terrain plat de 500 m2, titré, viabilisé, accès par une route goudronnée.',
            'listing_type' => 'sale',
            'property_type' => 'land',
            'price' => 90000000,
            'city' => 'Bouskoura',
            'land_area_m2' => 500,
            'land_use' => 'constructible',
            'frontage_m' => 18,
            'road_access' => true,
            'urban_info' => 'Zone R+2, COS 0.6',
            'bedrooms' => 4,
            'living_rooms' => 2,
            'condition' => 'new',
        ])
            ->assertCreated()
            ->assertJsonPath('data.land_use', 'constructible')
            ->assertJsonPath('data.frontage_m', 18)
            ->assertJsonPath('data.road_access', true)
            ->assertJsonPath('data.urban_info', 'Zone R+2, COS 0.6')
            ->assertJsonPath('data.bedrooms', null)
            ->assertJsonPath('data.living_rooms', null)
            ->assertJsonPath('data.condition', null);
    }

    public function test_a_land_needs_its_area_and_a_valid_land_use(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/agent/properties', [
            'title' => 'Terrain agricole',
            'description' => 'Terrain agricole avec puits, près de la route nationale.',
            'listing_type' => 'sale',
            'property_type' => 'land',
            'price' => 50000000,
            'city' => 'Settat',
            'land_use' => 'swamp',
        ])->assertStatus(422)->assertJsonValidationErrors(['land_area_m2', 'land_use']);
    }

    public function test_an_approved_agents_listing_is_online_at_once_for_clients(): void
    {
        $created = $this->withToken($this->token)->postJson('/api/v1/agent/properties', $this->apartment([
            'images' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 800, 600)],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonCount(2, 'data.images');

        // A visitor sees it, with how to reach the agent.
        $this->getJson('/api/v1/properties/'.$created->json('data.id'))
            ->assertOk()
            ->assertJsonPath('data.contact.agency_name', 'Atlas Immobilier')
            ->assertJsonPath('data.contact.whatsapp', '+212699999999')
            ->assertJsonPath('data.contact.phone', '+212612345678')
            ->assertJsonPath('data.contact.is_agent', true);

        $this->getJson('/api/v1/properties?city=Casablanca&district=maarif&min_surface=100&max_surface=200')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/properties?district=Anfa')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/properties?max_surface=100')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_without_auto_publish_the_listing_waits_for_review(): void
    {
        config(['bimyou.properties.auto_publish' => false]);

        $this->withToken($this->token)->postJson('/api/v1/agent/properties', $this->apartment())
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_editing_a_published_listing_keeps_it_online(): void
    {
        $id = $this->withToken($this->token)->postJson('/api/v1/agent/properties', $this->apartment())->json('data.id');

        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$id}", $this->apartment(['price' => 140000000]))
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.price', 140000000);
    }

    public function test_the_deal_is_closed_as_sold_or_rented_and_leaves_the_catalogue(): void
    {
        $sale = $this->withToken($this->token)->postJson('/api/v1/agent/properties', $this->apartment())->json('data.id');
        $rent = $this->withToken($this->token)->postJson('/api/v1/agent/properties', $this->apartment(['listing_type' => 'rent', 'price' => 600000]))->json('data.id');

        // A sale cannot be "rented" and vice versa.
        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$sale}/close", ['status' => 'rented'])->assertStatus(422);
        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$rent}/close", ['status' => 'sold'])->assertStatus(422);
        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$sale}/close", ['status' => 'archived'])->assertStatus(422);

        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$sale}/close", ['status' => 'sold'])
            ->assertOk()->assertJsonPath('data.status', 'sold');
        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$rent}/close", ['status' => 'rented'])
            ->assertOk()->assertJsonPath('data.status', 'rented');

        $this->getJson('/api/v1/properties')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(PropertyStatus::Sold, Property::query()->findOrFail($sale)->status);

        // Back on the market.
        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$sale}/reopen")
            ->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_an_agent_cannot_close_someone_elses_listing(): void
    {
        $other = User::factory()->agent()->create();
        $foreign = Property::factory()->create(['user_id' => $other->id]);

        $this->withToken($this->token)->postJson("/api/v1/agent/properties/{$foreign->id}/close", ['status' => 'sold'])
            ->assertForbidden();
    }
}
