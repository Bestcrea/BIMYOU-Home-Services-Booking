<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ServiceCategory;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class WebRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
        config(['bimyou.verification.required' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function clientPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Amina Benali',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'email' => 'amina@example.test',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'privacy_consent' => '1',
        ], $overrides);
    }

    public function test_register_page_offers_a_choice_between_client_and_professional(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('I am a client')
            ->assertSee('I am a professional')
            ->assertSee(route('register.client'), false)
            ->assertSee(route('register.tradesperson'), false);
    }

    public function test_client_form_is_split_into_steps_with_a_consent_checkbox(): void
    {
        $this->get('/register/client')
            ->assertOk()
            ->assertSee('data-wizard', false)
            ->assertSee('name="address"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="privacy_consent"', false)
            ->assertSee(route('privacy'), false)
            ->assertSee(route('terms'), false);
    }

    public function test_professional_form_asks_for_trade_and_experience(): void
    {
        ServiceCategory::factory()->create(['name' => 'Plumbers']);

        $this->get('/register/tradesperson')
            ->assertOk()
            ->assertSee('data-wizard', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="years_experience"', false)
            ->assertSee('name="address"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Plumbers');
    }

    public function test_client_cannot_register_without_ticking_the_consent(): void
    {
        $data = $this->clientPayload();
        unset($data['privacy_consent']);

        $this->post('/register/client', $data)->assertSessionHasErrors('privacy_consent');
        $this->assertSame(0, User::query()->count());
    }

    public function test_client_must_fill_address_city_and_confirm_the_password(): void
    {
        $this->post('/register/client', $this->clientPayload([
            'address' => '',
            'city' => '',
            'password_confirmation' => 'different12',
        ]))->assertSessionHasErrors(['address', 'city', 'password_confirmation']);

        $this->assertSame(0, User::query()->count());
    }

    public function test_client_registration_stores_profile_and_consent_time(): void
    {
        Carbon::setTestNow('2026-11-23 20:00:00');

        $this->post('/register/client', $this->clientPayload())
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'amina@example.test')->firstOrFail();
        $this->assertSame(UserRole::Client, $user->role);
        $this->assertSame('2026-11-23 20:00:00', $user->privacy_consent_at?->format('Y-m-d H:i:s'));
        $this->assertSame('12 rue des Orangers', $user->clientProfile?->default_address);
        $this->assertSame('Casablanca', $user->clientProfile?->default_city);
        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_professional_registration_stores_address_trade_and_experience(): void
    {
        $category = ServiceCategory::factory()->create();

        $this->post('/register/tradesperson', [
            'name' => 'Karim Idrissi',
            'address' => '5 avenue Hassan II',
            'city' => 'Rabat',
            'category_id' => $category->id,
            'years_experience' => 8,
            'email' => 'karim@example.test',
            'password' => 'password12',
            'password_confirmation' => 'password12',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'karim@example.test')->firstOrFail();
        $this->assertSame(UserRole::Tradesperson, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);

        $profile = $user->tradespersonProfile;
        $this->assertNotNull($profile);
        $this->assertSame(8, $profile->years_experience);
        $this->assertSame('5 avenue Hassan II', $profile->address);
        $this->assertSame('Rabat', $profile->city);
        $this->assertSame($category->id, $profile->services()->firstOrFail()->category_id);
    }

    public function test_professional_requires_matching_password_confirmation_and_city(): void
    {
        $category = ServiceCategory::factory()->create();

        $this->post('/register/tradesperson', [
            'name' => 'Karim Idrissi',
            'address' => '5 avenue Hassan II',
            'category_id' => $category->id,
            'years_experience' => 8,
            'email' => 'karim@example.test',
            'password' => 'password12',
            'password_confirmation' => 'nope',
        ])->assertSessionHasErrors(['city', 'password_confirmation']);

        $this->assertSame(0, User::query()->count());
    }
}
