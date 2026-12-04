<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PriceType;
use App\Enums\VerificationStatus;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_category_listing_returns_the_tree(): void
    {
        $parent = ServiceCategory::factory()->create([
            'name' => 'Engineers',
            'slug' => 'engineers',
        ]);
        ServiceCategory::factory()->create([
            'name' => 'Structural',
            'slug' => 'structural',
            'parent_id' => $parent->id,
        ]);
        ServiceCategory::factory()->create([
            'name' => 'Plumbers',
            'slug' => 'plumbers',
        ]);

        $this->getJson('/api/v1/services/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Engineers')
            ->assertJsonPath('data.0.children.0.name', 'Structural')
            ->assertJsonPath('data.1.name', 'Plumbers')
            ->assertJsonPath('data.1.children', []);
    }

    public function test_radius_search_returns_only_approved_pros_within_range(): void
    {
        $category = ServiceCategory::factory()->create(['slug' => 'plumbers-search']);
        $otherCategory = ServiceCategory::factory()->create(['slug' => 'painters-search']);

        $originLat = 48.8566;
        $originLng = 2.3522;

        $nearbyApproved = $this->makePro('Nearby Approved', $category, VerificationStatus::Approved, 48.8600, 2.3500, 15, 4.80);
        $this->makePro('Nearby Pending', $category, VerificationStatus::Pending, 48.8570, 2.3510, 15, 5.00);
        $this->makePro('Far Approved', $category, VerificationStatus::Approved, 45.7640, 4.8357, 15, 4.90);
        $this->makePro('Nearby Other Trade', $otherCategory, VerificationStatus::Approved, 48.8580, 2.3530, 15, 4.70);

        $response = $this->getJson('/api/v1/services/tradespeople?'.http_build_query([
            'category_id' => $category->id,
            'lat' => $originLat,
            'lng' => $originLng,
            'radius_km' => 20,
        ]));

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame($nearbyApproved->id, $response->json('data.0.id'));
        $this->assertNotNull($response->json('data.0.distance_km'));
        $this->assertLessThan(5, $response->json('data.0.distance_km'));
    }

    public function test_public_tradesperson_profile_includes_paginated_reviews(): void
    {
        $category = ServiceCategory::factory()->create();
        $pro = $this->makePro('Karim', $category, VerificationStatus::Approved, 48.85, 2.35, 10, 4.50);

        $client = User::factory()->client()->create();
        Review::factory()->count(3)->create([
            'tradesperson_id' => $pro->id,
            'client_id' => $client->id,
        ]);

        $this->getJson('/api/v1/tradespeople/'.$pro->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Karim')
            ->assertJsonPath('data.rating_avg', '4.50')
            ->assertJsonPath('reviews.meta.total', 3);
    }

    private function makePro(
        string $name,
        ServiceCategory $category,
        VerificationStatus $status,
        float $lat,
        float $lng,
        int $radiusKm,
        float $rating,
    ): User {
        $user = User::factory()->tradesperson()->create(['name' => $name]);
        $profile = TradespersonProfile::factory()->for($user)->create([
            'verification_status' => $status,
            'lat' => $lat,
            'lng' => $lng,
            'service_radius_km' => $radiusKm,
            'rating_avg' => $rating,
        ]);
        TradespersonService::factory()->for($profile, 'tradesperson')->create([
            'category_id' => $category->id,
            'price_type' => PriceType::Hourly,
            'base_price' => 4500,
        ]);

        return $user;
    }
}
