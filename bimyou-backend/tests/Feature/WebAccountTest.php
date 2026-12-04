<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebAccountTest extends TestCase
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

    public function test_guests_are_redirected_to_sign_in(): void
    {
        $this->get(route('account'))->assertRedirect(route('login'));

        $this->put(route('account.password'), [
            'current_password' => 'password',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertRedirect(route('login'));
    }

    public function test_client_sees_their_details_and_the_dashboard_link(): void
    {
        $user = User::factory()->client()->create([
            'name' => 'Amina Benali',
            'email' => 'amina@example.test',
            'phone' => '+33611111111',
        ]);

        $this->actingAs($user)
            ->get(route('account'))
            ->assertOk()
            ->assertSee('Amina Benali')
            ->assertSee('amina@example.test')
            ->assertSee('+33611111111')
            ->assertSee('Client')
            ->assertSee('Go to dashboard')
            ->assertSee(route('dashboard'), false)
            ->assertSee('Sign out')
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertDontSee('Open admin panel');
    }

    public function test_tradesperson_account_shows_the_role(): void
    {
        $user = User::factory()->tradesperson()->create(['name' => 'Youssef Alami']);

        $this->actingAs($user)
            ->get(route('account'))
            ->assertOk()
            ->assertSee('Youssef Alami')
            ->assertSee('Tradesperson')
            ->assertSee('Go to dashboard');
    }

    public function test_staff_user_gets_the_admin_panel_link_instead_of_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Site Admin']);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('account'))
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Open admin panel')
            ->assertDontSee('Go to dashboard');
    }

    public function test_dashboards_link_to_the_account_page(): void
    {
        $client = User::factory()->client()->create();
        $pro = User::factory()->tradesperson()->create();

        $this->actingAs($client)->get(route('dashboard'))->assertOk()->assertSee(route('account'), false);
        $this->actingAs($pro)->get(route('dashboard'))->assertOk()->assertSee(route('account'), false);
    }

    public function test_password_can_be_changed_and_other_sessions_are_revoked(): void
    {
        $user = User::factory()->client()->create();
        $user->createToken('mobile');
        $oldRememberToken = $user->remember_token;

        $this->actingAs($user)
            ->from(route('account'))
            ->put(route('account.password'), [
                'current_password' => 'password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertRedirect(route('account'))
            ->assertSessionHas('status', 'Password updated.')
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-1', $user->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNotSame($oldRememberToken, $user->remember_token);

        // The caller stays signed in.
        $this->assertAuthenticatedAs($user);
        $this->get(route('account'))->assertOk();
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->client()->create();

        $this->actingAs($user)
            ->from(route('account'))
            ->put(route('account.password'), [
                'current_password' => 'not-my-password',
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])
            ->assertRedirect(route('account'))
            ->assertSessionHasErrors(['current_password' => 'The current password is incorrect.']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_at_least_eight_characters(): void
    {
        $user = User::factory()->client()->create();

        $this->actingAs($user)
            ->from(route('account'))
            ->put(route('account.password'), [
                'current_password' => 'password',
                'password' => 'new-password-1',
                'password_confirmation' => 'something-else',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->from(route('account'))
            ->put(route('account.password'), [
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_account_page_renders_in_arabic_and_french(): void
    {
        $user = User::factory()->client()->create();

        $this->actingAs($user)->withUnencryptedCookie('bimyon_locale', 'ar')
            ->get(route('account'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('تغيير كلمة المرور');

        $this->actingAs($user)->withUnencryptedCookie('bimyon_locale', 'fr')
            ->get(route('account'))
            ->assertOk()
            ->assertSee('Changer le mot de passe');
    }
}
