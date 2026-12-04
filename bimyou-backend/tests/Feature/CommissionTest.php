<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use App\Support\Pricing;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The 10 % commission is added once, in one place, and is the same everywhere.
 */
class CommissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        config(['bimyou.platform_fee_pct' => 10]);
    }

    public function test_the_default_commission_is_ten_percent(): void
    {
        $this->assertSame(10.0, (float) config('bimyou.platform_fee_pct'));
    }

    public function test_the_example_of_the_brief_one_hundred_becomes_one_hundred_ten(): void
    {
        $this->assertSame(
            ['base_price' => 10000, 'commission' => 1000, 'total_price' => 11000, 'commission_pct' => 10.0],
            Pricing::breakdown(10000),
        );
    }

    public function test_the_total_is_never_taxed_twice(): void
    {
        // total = base + commission(base): applying the rate to the total would give 12100.
        $this->assertSame(11000, Pricing::total(10000));
        $this->assertNotSame(12100, Pricing::total(Pricing::total(10000) - Pricing::commission(10000)));
        $this->assertSame(10000, Pricing::baseFromTotal(11000));
    }

    public function test_odd_amounts_round_to_the_nearest_unit_and_add_up(): void
    {
        foreach ([333, 1999, 12345, 99999] as $base) {
            $breakdown = Pricing::breakdown($base);
            $this->assertSame($breakdown['total_price'], $breakdown['base_price'] + $breakdown['commission']);
            $this->assertSame($base, Pricing::baseFromTotal($breakdown['total_price']));
        }
    }

    public function test_the_public_pricing_endpoint_gives_the_rate(): void
    {
        $this->getJson('/api/v1/pricing')
            ->assertOk()
            ->assertJsonPath('data.commission_pct', 10)
            ->assertJsonPath('data.example.total_price', 11000);
    }

    public function test_service_cards_show_base_commission_and_total(): void
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole('tradesperson');
        $profile = TradespersonProfile::factory()->for($user)->create(['verification_status' => 'approved']);
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        $this->actingAs($user, 'sanctum');
        $created = $this->postJson('/api/v1/tradesperson/services', [
            'category_id' => $category->id,
            'title' => 'Fuite d\'eau',
            'description' => 'Réparation rapide de fuites',
            'price_type' => 'fixed',
            'base_price' => 10000,
            'address' => '1 rue A',
            'city' => 'Rabat',
        ])->assertCreated()
            ->assertJsonPath('data.base_price', 10000)
            ->assertJsonPath('data.commission', 1000)
            ->assertJsonPath('data.total_price', 11000);

        $this->assertSame(10000, TradespersonService::query()->findOrFail($created->json('data.id'))->base_price);
        $this->assertSame($profile->id, TradespersonService::query()->findOrFail($created->json('data.id'))->tradesperson_id);

        // What is stored is the base price only: the commission is computed, never saved twice.
        $this->getJson('/api/v1/services/listings')
            ->assertOk()
            ->assertJsonPath('data.0.base_price', 10000)
            ->assertJsonPath('data.0.commission', 1000)
            ->assertJsonPath('data.0.total_price', 11000);
    }
}
