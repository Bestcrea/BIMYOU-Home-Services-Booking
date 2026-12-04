<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\OtpCode;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        // The public site defaults to Arabic; these tests assert the English copy.
        $this->withUnencryptedCookie('bimyon_locale', 'en');
    }

    public function test_home_page_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Trusted tradespeople')
            ->assertSee('From Tangier to Lagouira');
    }

    public function test_client_registers_and_is_signed_in_without_any_verification(): void
    {
        config(['bimyou.verification.required' => false]);

        $this->get('/register/client')->assertOk();

        $this->post('/register/client', [
            'name' => 'Amina Benali',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'email' => 'amina@example.test',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'privacy_consent' => '1',
        ])
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'amina@example.test')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Client, $user->role);
        $this->assertNull($user->email_verified_at, 'nothing is claimed to be verified');
        $this->assertSame(0, OtpCode::query()->where('user_id', $user->id)->count());

        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Your dashboard')
            ->assertSee('Amina Benali');
    }

    public function test_home_page_is_arabic_rtl(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'ar')
            ->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('BIMYON')
            ->assertSee('المدن المغطاة');
    }

    public function test_home_page_renders_in_french(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'fr')
            ->get('/')
            ->assertOk()
            ->assertSee('lang="fr"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('De Tanger à Lagouira');
    }

    public function test_language_switch_queues_the_locale_cookie_and_redirects_back(): void
    {
        $this->from('/services')
            ->get(route('locale.switch', 'fr'))
            ->assertRedirect('/services')
            ->assertCookie('bimyon_locale', 'fr', false);

        $this->get('/lang/de')->assertNotFound();
    }
}
