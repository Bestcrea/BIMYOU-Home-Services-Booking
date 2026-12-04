<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PriceType;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use App\Support\CategoryIcon;
use App\Support\PublicSite;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServicesSectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
        Storage::fake('public');
    }

    private function approvedPro(string $name, string $city = 'Rabat'): TradespersonProfile
    {
        $user = User::factory()->tradesperson()->create(['name' => $name]);

        return TradespersonProfile::factory()->approved()->create(['user_id' => $user->id, 'city' => $city]);
    }

    public function test_services_of_approved_professionals_appear_with_title_price_city_and_cover(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);
        $profile = $this->approvedPro('Youssef Alami');
        $profile->services()->create([
            'category_id' => $category->id,
            'title' => 'Leak repair express',
            'price_type' => PriceType::Hourly,
            'base_price' => 15000,
            'city' => 'Casablanca',
            'cover_path' => 'services/cover.jpg',
            'is_active' => true,
        ]);

        $response = $this->get(route('services.index'))->assertOk();

        $response->assertSee('Leak repair express')
            ->assertSee('Youssef Alami')
            ->assertSee('Casablanca')
            ->assertSee(e(PublicSite::priceLabel(PriceType::Hourly, 15000, true)), false)
            ->assertSee(Storage::disk('public')->url('services/cover.jpg'), false)
            ->assertSee(route('professionals.show', $profile->user_id), false)
            ->assertSee('data-sv-track', false);
    }

    public function test_a_service_without_a_title_uses_the_category_name_and_falls_back_to_a_portfolio_photo(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Painters', 'slug' => 'painters', 'parent_id' => null]);
        $profile = $this->approvedPro('Salma Idrissi');
        $profile->services()->create(['category_id' => $category->id, 'price_type' => PriceType::Quote, 'base_price' => 0, 'is_active' => true]);
        $profile->portfolioImages()->create(['path' => 'portfolio/work1.jpg', 'sort_order' => 1]);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('Quote on request')
            ->assertSee(Storage::disk('public')->url('portfolio/work1.jpg'), false);

        $service = TradespersonService::query()->firstOrFail()->load('category', 'tradesperson.portfolioImages');
        $this->assertSame('Painters', $service->displayTitle());
    }

    public function test_hidden_services_and_unapproved_professionals_are_not_listed(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);

        $ok = $this->approvedPro('Visible Pro');
        $ok->services()->create(['category_id' => $category->id, 'title' => 'Visible service', 'price_type' => PriceType::Fixed, 'base_price' => 5000, 'is_active' => true]);

        $ok->services()->create(['category_id' => ServiceCategory::factory()->create(['parent_id' => null])->id, 'title' => 'Hidden service', 'price_type' => PriceType::Fixed, 'base_price' => 5000, 'is_active' => false]);

        $pendingUser = User::factory()->tradesperson()->create();
        $pending = TradespersonProfile::factory()->create(['user_id' => $pendingUser->id]);
        $pending->services()->create(['category_id' => $category->id, 'title' => 'Pending pro service', 'price_type' => PriceType::Fixed, 'base_price' => 5000, 'is_active' => true]);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('Visible service')
            ->assertDontSee('Hidden service')
            ->assertDontSee('Pending pro service');
    }

    public function test_services_can_be_filtered_by_city_and_search(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);
        $rabat = $this->approvedPro('Pro Rabat', 'Rabat');
        $rabat->services()->create(['category_id' => $category->id, 'title' => 'Rabat service', 'price_type' => PriceType::Fixed, 'base_price' => 5000, 'is_active' => true]);

        $fes = $this->approvedPro('Pro Fes', 'Fes');
        $fes->services()->create(['category_id' => ServiceCategory::factory()->create(['parent_id' => null])->id, 'title' => 'Fes service', 'price_type' => PriceType::Fixed, 'base_price' => 5000, 'city' => 'Fes', 'is_active' => true]);

        $this->get(route('services.index', ['city' => 'Rabat']))->assertOk()->assertSee('Rabat service')->assertDontSee('Fes service');
        $this->get(route('services.index', ['q' => 'Fes service']))->assertOk()->assertSee('Fes service')->assertDontSee('Rabat service');
        $this->get(route('services.index', ['city' => 'Atlantis']))->assertOk()->assertSee('Rabat service')->assertSee('Fes service');
    }

    public function test_categories_are_icons_in_a_slider_and_real_estate_is_a_separate_section(): void
    {
        ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers', 'parent_id' => null]);
        $re = ServiceCategory::factory()->create(['name' => ServiceCategory::REAL_ESTATE_NAME, 'slug' => ServiceCategory::REAL_ESTATE_SLUG, 'parent_id' => null]);
        ServiceCategory::factory()->create(['name' => 'Apartments for Sale', 'slug' => ServiceCategory::REAL_ESTATE_SLUG.'-apartments-for-sale', 'parent_id' => $re->id]);

        $html = (string) $this->get(route('services.index'))->assertOk()->getContent();

        $this->assertStringContainsString('class="sv-cat"', $html);
        $this->assertSame(1, substr_count($html, 'class="sv-cat"'), 'Only the trade appears among the category icons.');
        $this->assertStringContainsString('class="sv-cat-ic"', $html);
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('sv-re', $html);
        $this->assertStringContainsString('Apartments for Sale', $html);
        $this->assertStringContainsString(e(route('properties.index', ['listing_type' => 'sale'])), $html);
    }

    public function test_category_icons_are_distinct_per_trade(): void
    {
        $this->assertSame('plumbing', CategoryIcon::kind('plumbers'));
        $this->assertSame('electricity', CategoryIcon::kind('electricians'));
        $this->assertSame('painting', CategoryIcon::kind('painters-decorators'));
        $this->assertSame('appliance', CategoryIcon::kind('appliance-repair'));
        $this->assertSame('garden', CategoryIcon::kind('gardeners-landscapers'));
        $this->assertSame('survey', CategoryIcon::kind('land-surveyors'));
        $this->assertSame('realestate', CategoryIcon::kind('land-houses-for-sale'));
        $this->assertSame('generic', CategoryIcon::kind('something-unknown'));
    }

    // ------------------------------------------------ the professional's side

    public function test_a_professional_publishes_a_service_with_a_title_and_a_cover(): void
    {
        $profile = $this->approvedPro('Youssef Alami');
        $pro = $profile->user;
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        $this->actingAs($pro)->post(route('dash.my-services.store'), [
            'category_id' => $category->id,
            'title' => 'Bathroom installation',
            'price_type' => 'fixed',
            'price' => '2500',
            'city' => 'Rabat',
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 500),
        ])->assertRedirect(route('dash.my-services'));

        $service = TradespersonService::query()->firstOrFail();
        $this->assertSame('Bathroom installation', $service->title);
        $this->assertSame(250000, $service->base_price);
        $this->assertNotNull($service->cover_path);
        Storage::disk('public')->assertExists($service->cover_path);

        $this->get(route('services.index'))->assertOk()->assertSee('Bathroom installation');

        // Replacing then removing the cover deletes the files.
        $old = $service->cover_path;
        $this->actingAs($pro)->put(route('dash.my-services.update', $service), [
            'category_id' => $category->id, 'price_type' => 'fixed', 'price' => '2500',
            'cover' => UploadedFile::fake()->image('new.jpg', 800, 500),
        ])->assertRedirect();
        $service->refresh();
        $this->assertNotSame($old, $service->cover_path);
        Storage::disk('public')->assertMissing($old);

        $current = $service->cover_path;
        $this->actingAs($pro)->put(route('dash.my-services.update', $service), [
            'category_id' => $category->id, 'price_type' => 'fixed', 'price' => '2500', 'remove_cover' => '1',
        ])->assertRedirect();
        $this->assertNull($service->fresh()->cover_path);
        Storage::disk('public')->assertMissing($current);
    }

    public function test_the_cover_must_be_an_image_and_deleting_a_service_removes_its_cover(): void
    {
        $profile = $this->approvedPro('Youssef Alami');
        $pro = $profile->user;
        $category = ServiceCategory::factory()->create(['parent_id' => null]);

        $this->actingAs($pro)->post(route('dash.my-services.store'), [
            'category_id' => $category->id, 'price_type' => 'quote',
            'cover' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('cover');

        $this->actingAs($pro)->post(route('dash.my-services.store'), [
            'category_id' => $category->id, 'price_type' => 'quote', 'cover' => UploadedFile::fake()->image('c.png'),
        ])->assertRedirect();

        $service = TradespersonService::query()->firstOrFail();
        $path = $service->cover_path;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($pro)->delete(route('dash.my-services.destroy', $service))->assertRedirect();
        Storage::disk('public')->assertMissing($path);
    }
}
