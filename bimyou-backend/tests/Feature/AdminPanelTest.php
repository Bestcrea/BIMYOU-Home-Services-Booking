<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guests_opening_the_admin_panel_land_on_the_admin_sign_in_page(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/payouts')->assertRedirect(route('admin.login'));
    }

    public function test_guests_opening_a_client_page_still_land_on_the_client_sign_in_page(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
    }

    public function test_forgotten_staff_password_can_be_reset_from_the_command_line(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@bimyou.test']);
        $admin->assignRole('admin');

        $this->artisan('bimyou:reset-admin-password', ['email' => 'boss@bimyou.test'])
            ->expectsQuestion('New password (min 12 characters, letters and numbers, hidden)', 'Fresh-Passw0rd-123')
            ->expectsQuestion('Confirm the new password', 'Fresh-Passw0rd-123')
            ->assertSuccessful();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Fresh-Passw0rd-123', $admin->fresh()->password));
    }

    public function test_reset_command_refuses_accounts_that_are_not_staff(): void
    {
        User::factory()->create(['email' => 'client@bimyou.test']);

        $this->artisan('bimyou:reset-admin-password', ['email' => 'client@bimyou.test'])->assertFailed();
    }

    public function test_admin_panel_follows_the_back_office_language_cookie(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->withUnencryptedCookie('bimyou_admin_locale', 'fr')
            ->get('/admin')
            ->assertOk()
            ->assertSee('lang="fr"', false)
            ->assertSee('Tableau de bord')
            ->assertSee('Mode sombre', false);

        $this->actingAs($admin)
            ->withUnencryptedCookie('bimyou_admin_locale', 'ar')
            ->get('/admin')
            ->assertOk()
            ->assertSee('dir="rtl"', false);
    }

    public function test_language_menu_sets_the_back_office_cookie_and_returns_to_the_page(): void
    {
        $response = $this->from('/admin/login')->get('/admin/language/ar');

        $response->assertRedirect(route('admin.login'));
        $response->assertCookie('bimyou_admin_locale', 'ar', false);
    }

    public function test_language_menu_rejects_unknown_languages(): void
    {
        $this->get('/admin/language/de')->assertNotFound();
    }

    public function test_support_user_cannot_access_payouts(): void
    {
        $support = User::factory()->admin()->create([
            'email' => 'support@bimyou.test',
        ]);
        $support->assignRole('support');

        $this->actingAs($support)
            ->get('/admin/payouts')
            ->assertForbidden();
    }

    public function test_support_user_cannot_access_roles(): void
    {
        $support = User::factory()->admin()->create([
            'email' => 'support@bimyou.test',
        ]);
        $support->assignRole('support');

        $this->actingAs($support)
            ->get('/admin/roles')
            ->assertForbidden();
    }

    public function test_admin_user_can_access_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@bimyou.test',
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_finance_user_can_access_payouts(): void
    {
        $finance = User::factory()->admin()->create([
            'email' => 'finance@bimyou.test',
        ]);
        $finance->assignRole('finance');

        $this->actingAs($finance)
            ->get('/admin/payouts')
            ->assertOk();
    }

    public function test_admin_user_can_access_the_marketing_cms_pages(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin-cms@bimyou.test',
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/admin/sliders')->assertOk();
        $this->actingAs($admin)->get('/admin/offers')->assertOk();
        $this->actingAs($admin)->get('/admin/coupons')->assertOk();
    }
}
