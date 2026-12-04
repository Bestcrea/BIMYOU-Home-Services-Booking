<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PriceType;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        Storage::fake(config('bimyou.uploads_disk'));
    }

    private function pro(string $name = 'Youssef Alami'): User
    {
        $user = User::factory()->tradesperson()->create(['name' => $name]);
        TradespersonProfile::factory()->approved()->create(['user_id' => $user->id, 'city' => 'Rabat']);

        return $user->fresh();
    }

    public function test_public_service_listings_show_title_cover_price_and_city(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);
        $pro = $this->pro();
        $pro->tradespersonProfile->services()->create([
            'category_id' => $category->id, 'title' => 'Leak repair', 'price_type' => PriceType::Fixed,
            'base_price' => 15000, 'city' => 'Casablanca', 'cover_path' => 'services/a.jpg', 'is_active' => true,
        ]);

        $re = ServiceCategory::factory()->create(['name' => ServiceCategory::REAL_ESTATE_NAME, 'slug' => ServiceCategory::REAL_ESTATE_SLUG, 'parent_id' => null]);
        $other = $this->pro('Other Pro');
        $other->tradespersonProfile->services()->create(['category_id' => $re->id, 'title' => 'Hidden estate', 'price_type' => PriceType::Quote, 'base_price' => 0, 'is_active' => true]);

        $this->getJson('/api/v1/services/listings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Leak repair')
            ->assertJsonPath('data.0.city', 'Casablanca')
            ->assertJsonPath('data.0.base_price', 15000)
            ->assertJsonPath('data.0.tradesperson.name', 'Youssef Alami')
            ->assertJsonPath('data.0.category.slug', 'plumbers');

        $this->getJson('/api/v1/services/listings?category_id='.$category->id)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/services/listings?q=nothingmatches')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_pro_publishes_a_mission_with_title_and_cover_through_the_api(): void
    {
        $pro = $this->pro();
        $category = ServiceCategory::factory()->create(['parent_id' => null]);
        Sanctum::actingAs($pro);

        $response = $this->post('/api/v1/tradesperson/services', [
            'category_id' => $category->id,
            'title' => 'Bathroom installation',
            'price_type' => 'fixed',
            'base_price' => 250000,
            'city' => 'Rabat',
            'cover' => UploadedFile::fake()->image('c.jpg', 800, 500),
        ], ['Accept' => 'application/json'])->assertCreated();

        $response->assertJsonPath('data.title', 'Bathroom installation');
        $this->assertNotNull($response->json('data.cover_url'));
        $id = (int) $response->json('data.id');

        $this->post('/api/v1/tradesperson/services/'.$id, ['_method' => 'PUT', 'remove_cover' => '1'], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.cover_url', null);
    }

    public function test_a_client_manages_favourites_and_the_profile_reports_it(): void
    {
        $client = User::factory()->client()->create();
        $client->clientProfile()->create([]);
        $pro = $this->pro();

        Sanctum::actingAs($client);

        $this->postJson('/api/v1/client/favorites/'.$pro->id)->assertOk()->assertJsonPath('is_favorite', true);
        $this->getJson('/api/v1/client/favorites')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $pro->id);
        $this->getJson('/api/v1/tradespeople/'.$pro->id)->assertOk()->assertJsonPath('data.is_favorite', true);
        $this->postJson('/api/v1/client/favorites/'.$pro->id)->assertOk()->assertJsonPath('is_favorite', false);
        $this->getJson('/api/v1/client/favorites')->assertOk()->assertJsonCount(0, 'data');

        // Professionals cannot use favourites.
        Sanctum::actingAs($pro);
        $this->getJson('/api/v1/client/favorites')->assertForbidden();
    }

    public function test_portfolio_photos_can_be_added_captioned_and_removed(): void
    {
        $pro = $this->pro();
        Sanctum::actingAs($pro);

        $this->post('/api/v1/tradesperson/portfolio', [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
            'caption' => 'Kitchen',
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonCount(2, 'data');

        $id = (int) $this->getJson('/api/v1/tradesperson/portfolio')->assertOk()->json('data.0.id');

        $this->postJson('/api/v1/tradesperson/portfolio/'.$id, ['_method' => 'PUT', 'caption' => 'New'])->assertOk()->assertJsonPath('data.caption', 'New');
        $this->getJson('/api/v1/tradespeople/'.$pro->id)->assertOk()->assertJsonCount(2, 'data.portfolio');
        $this->deleteJson('/api/v1/tradesperson/portfolio/'.$id)->assertNoContent();
        $this->getJson('/api/v1/tradesperson/portfolio')->assertOk()->assertJsonCount(1, 'data');

        // Another professional cannot touch it.
        $intruder = $this->pro('Intruder');
        $otherId = (int) $this->getJson('/api/v1/tradesperson/portfolio')->json('data.0.id');
        Sanctum::actingAs($intruder);
        $this->deleteJson('/api/v1/tradesperson/portfolio/'.$otherId)->assertNotFound();
    }

    public function test_avatar_upload_and_removal(): void
    {
        $pro = $this->pro();
        Sanctum::actingAs($pro);

        $response = $this->post('/api/v1/account/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg')], ['Accept' => 'application/json'])->assertOk();
        $this->assertNotNull($response->json('data.avatar_url'));

        $this->post('/api/v1/account/avatar', ['avatar' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertStatus(422);

        $this->deleteJson('/api/v1/account/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);
    }

    public function test_dashboards_notifications_read_all(): void
    {
        $client = User::factory()->client()->create();
        $client->clientProfile()->create([]);
        Sanctum::actingAs($client);
        $this->getJson('/api/v1/client/dashboard')->assertOk()->assertJsonStructure(['data' => ['total', 'active', 'completed', 'favorites', 'months']]);
        $this->getJson('/api/v1/tradesperson/dashboard')->assertForbidden();
        $this->postJson('/api/v1/notifications/read-all')->assertOk();

        Sanctum::actingAs($this->pro());
        $this->getJson('/api/v1/tradesperson/dashboard')->assertOk()->assertJsonStructure(['data' => ['active', 'requests', 'earnings', 'profile_steps', 'months']]);
        $this->getJson('/api/v1/client/dashboard')->assertForbidden();
    }
}
