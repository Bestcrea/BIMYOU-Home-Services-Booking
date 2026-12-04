<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\Plans;
use App\Models\Plan;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Home page sections: why choose us, process, plans and the trades slider.
 */
class HomeSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        config(['bimyou.currency' => 'EUR']);
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function locales(): array
    {
        return [
            'english' => ['en', 'Why choose BIMYON?', 'How we select our professionals', 'Simple plans for everyone'],
            'french' => ['fr', 'Pourquoi choisir BIMYON ?', 'Comment nous sélectionnons nos professionnels', 'Des plans simples pour tous'],
            'arabic' => ['ar', 'لماذا تختار BIMYON؟', 'كيف نختار محترفينا', 'خطط بسيطة للجميع'],
        ];
    }

    #[DataProvider('locales')]
    public function test_home_shows_the_new_sections_in_every_language(string $locale, string $why, string $process, string $plans): void
    {
        $this->seed(ServiceCategorySeeder::class);
        $this->seed(PlanSeeder::class);

        $this->withUnencryptedCookie('bimyon_locale', $locale)
            ->get('/')
            ->assertOk()
            ->assertSee($why)
            ->assertSee($process)
            ->assertSee($plans);
    }

    public function test_trades_slider_lists_each_trade_with_its_animated_art(): void
    {
        $this->seed(ServiceCategorySeeder::class);

        $this->withUnencryptedCookie('bimyon_locale', 'en')
            ->get('/')
            ->assertOk()
            ->assertSee('A pro for every trade')
            ->assertSee('data-tw-track', false)
            ->assertSee('class="ta ', false)
            ->assertSee(route('services.show', 'plumbers'), false)
            ->assertDontSee('Catering');
    }

    public function test_cities_section_is_a_map_of_morocco_from_tangier_to_lagouira(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'en')
            ->get('/')
            ->assertOk()
            ->assertSee('From Tangier to Lagouira')
            ->assertSee('class="cm-land"', false)
            ->assertSee('Laayoune')
            ->assertSee('Dakhla')
            ->assertSee('Lagouira')
            ->assertSee('data-city="Tangier"', false)
            ->assertDontSee('ct2-card', false);
    }

    public function test_trust_section_does_not_reuse_the_trades_slider_class_names(): void
    {
        $html = $this->withUnencryptedCookie('bimyon_locale', 'en')->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('class="ts-card"', $html);
        $this->assertStringNotContainsString('class="tr-card"', $html);
    }

    public function test_trades_slider_is_hidden_without_categories(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'en')
            ->get('/')
            ->assertOk()
            ->assertDontSee('A pro for every trade');
    }

    public function test_the_catering_category_is_no_longer_seeded(): void
    {
        $this->seed(ServiceCategorySeeder::class);

        $this->assertSame(0, ServiceCategory::query()->where('slug', 'like', 'catering-%')->count());
    }

    public function test_category_seeder_is_idempotent(): void
    {
        $this->seed(ServiceCategorySeeder::class);
        $count = ServiceCategory::query()->count();
        $this->seed(ServiceCategorySeeder::class);

        $this->assertSame($count, ServiceCategory::query()->count());
    }

    public function test_plans_show_prices_and_hide_inactive_plans(): void
    {
        Plan::factory()->create(['name' => 'Starter', 'slug' => 'starter', 'price_minor' => 4900, 'sort_order' => 1]);
        Plan::factory()->featured()->create(['name' => 'Pro Plus', 'slug' => 'pro-plus', 'price_minor' => null, 'price_note' => 'Custom quote', 'sort_order' => 2]);
        Plan::factory()->inactive()->create(['name' => 'Retired plan', 'slug' => 'retired']);

        $this->withUnencryptedCookie('bimyon_locale', 'en')
            ->get('/')
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('€49.00')
            ->assertSee('Pro Plus')
            ->assertSee('Custom quote')
            ->assertSee('Most popular')
            ->assertDontSee('Retired plan');
    }

    public function test_plan_seeder_does_not_overwrite_admin_edits(): void
    {
        $this->seed(PlanSeeder::class);
        Plan::query()->where('slug', 'client')->update(['price_minor' => 1500]);
        $this->seed(PlanSeeder::class);

        $this->assertSame(3, Plan::query()->count());
        $this->assertSame(1500, Plan::query()->where('slug', 'client')->value('price_minor'));
    }

    public function test_the_professional_plan_without_a_price_shows_the_platform_fee(): void
    {
        config(['bimyou.platform_fee_pct' => 12]);
        $this->seed(PlanSeeder::class);

        $this->withUnencryptedCookie('bimyon_locale', 'en')
            ->get('/')
            ->assertSee('12% platform fee');
    }

    public function test_admin_can_create_edit_and_delete_a_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('admin');

        Livewire::actingAs($admin)->test(Plans::class)
            ->call('create')
            ->set('name', 'Gold')
            ->set('audience', 'professional')
            ->set('price', '49.50')
            ->set('billing_period', 'month')
            ->set('features', "One\n\nTwo  \n")
            ->call('save')
            ->assertHasNoErrors();

        $plan = Plan::query()->where('name', 'Gold')->firstOrFail();
        $this->assertSame('gold', $plan->slug);
        $this->assertSame(4950, $plan->price_minor);
        $this->assertSame(['One', 'Two'], $plan->features);

        Livewire::actingAs($admin)->test(Plans::class)
            ->call('edit', $plan->id)
            ->set('price', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($plan->fresh()->price_minor);

        Livewire::actingAs($admin)->test(Plans::class)->call('delete', $plan->id);
        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }

    public function test_plan_validation_rejects_a_negative_price(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('admin');

        Livewire::actingAs($admin)->test(Plans::class)
            ->call('create')
            ->set('name', 'Bad')
            ->set('price', '-5')
            ->call('save')
            ->assertHasErrors('price');
    }

    public function test_plans_page_is_forbidden_for_a_client(): void
    {
        $client = User::factory()->client()->create();

        $this->actingAs($client)->get('/admin/plans')->assertForbidden();
    }
}
