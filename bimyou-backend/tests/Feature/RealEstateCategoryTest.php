<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ServiceCategory;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

/**
 * The extra trade categories and the category dedicated to selling land and houses.
 */
class RealEstateCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->seed(ServiceCategorySeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
    }

    public function test_seeder_adds_more_trade_categories(): void
    {
        $top = ServiceCategory::query()->whereNull('parent_id')->count();

        $this->assertGreaterThanOrEqual(25, $top);

        foreach (['Masons & Builders', 'Locksmiths', 'Home Cleaning', 'Air Conditioning & Heating', 'Pest Control'] as $name) {
            $this->assertTrue(ServiceCategory::query()->where('name', $name)->whereNull('parent_id')->exists(), $name.' missing');
        }
    }

    public function test_real_estate_category_and_specialisms_exist_once(): void
    {
        $category = ServiceCategory::query()->where('slug', ServiceCategory::REAL_ESTATE_SLUG)->firstOrFail();

        $this->assertSame(ServiceCategory::REAL_ESTATE_NAME, $category->name);
        $this->assertNull($category->parent_id);
        $this->assertSame(6, $category->children()->count());

        $this->seed(ServiceCategorySeeder::class);

        $this->assertSame(1, ServiceCategory::query()->where('slug', ServiceCategory::REAL_ESTATE_SLUG)->count());
        $this->assertSame(6, $category->children()->count());
    }

    public function test_every_real_estate_specialism_opens_the_matching_listings(): void
    {
        foreach (ServiceCategory::REAL_ESTATE_TYPES as $slug => $type) {
            $child = ServiceCategory::query()->where('slug', $slug)->firstOrFail();

            $this->assertTrue($child->isRealEstate());
            $this->assertSame(route('properties.index', ['listing_type' => 'sale', 'property_type' => $type]), $child->publicUrl());
        }
    }

    public function test_trade_categories_still_open_their_professionals(): void
    {
        $plumbers = ServiceCategory::query()->where('slug', 'plumbers')->firstOrFail();

        $this->assertFalse($plumbers->isRealEstate());
        $this->assertSame(route('services.show', 'plumbers'), $plumbers->publicUrl());
    }

    public function test_home_and_services_index_link_the_category_to_properties_for_sale(): void
    {
        $url = route('properties.index', ['listing_type' => 'sale']);

        $this->get('/')->assertOk()->assertSee('Land &amp; Houses for Sale', false)->assertSee(e($url), false);
        $this->get(route('services.index'))->assertOk()->assertSee('Land &amp; Houses for Sale', false)->assertSee(e($url), false);
    }

    public function test_real_estate_category_page_redirects_to_the_listings(): void
    {
        $this->get(route('services.show', ServiceCategory::REAL_ESTATE_SLUG))
            ->assertRedirect(route('properties.index', ['listing_type' => 'sale']));

        $this->get(route('services.show', 'land-houses-for-sale-land-for-sale'))
            ->assertRedirect(route('properties.index', ['listing_type' => 'sale', 'property_type' => 'land']));
    }

    public function test_sitemap_skips_the_real_estate_categories_but_keeps_the_trades(): void
    {
        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.route('services.show', 'plumbers').'</loc>', $xml);
        $this->assertStringNotContainsString('<loc>'.route('services.show', ServiceCategory::REAL_ESTATE_SLUG).'</loc>', $xml);
    }

    public function test_the_new_category_names_are_translated(): void
    {
        $names = ServiceCategory::query()->pluck('name');

        foreach (['fr', 'ar'] as $locale) {
            $translations = json_decode((string) file_get_contents(lang_path($locale.'.json')), true, 512, JSON_THROW_ON_ERROR);

            foreach ($names as $name) {
                $this->assertArrayHasKey($name, $translations, $name.' has no '.$locale.' translation');
            }
        }
    }
}
