<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\OtpCode;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
    }

    public function test_client_can_register_and_verify_otp(): void
    {
        $register = $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Amina Benali',
            'email' => 'amina@example.test',
            'password' => 'password12',
            'phone' => '+212600000001',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ]);

        $register
            ->assertCreated()
            ->assertJsonPath('status', 'pending_verification')
            ->assertJsonPath('data.role', UserRole::Client->value)
            ->assertJsonStructure(['data' => ['client_profile' => ['id']]])
            ->assertJsonMissingPath('token');

        $this->assertDatabaseHas('users', [
            'email' => 'amina@example.test',
            'role' => UserRole::Client->value,
        ]);
        $this->assertDatabaseHas('client_profiles', [
            'user_id' => $register->json('data.id'),
        ]);

        $otp = OtpCode::query()->where('user_id', $register->json('data.id'))->first();
        $this->assertNotNull($otp);

        $verify = $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'amina@example.test',
            'code' => $otp->code,
        ]);

        $verify
            ->assertOk()
            ->assertJsonPath('data.role', UserRole::Client->value)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token', 'data' => ['id', 'role', 'client_profile']]);

        $this->assertNotNull(User::query()->find($register->json('data.id'))?->email_verified_at);
    }

    public function test_tradesperson_can_register_and_verify_otp(): void
    {
        $category = ServiceCategory::factory()->create();

        $register = $this->postJson('/api/v1/auth/register/tradesperson', [
            'name' => 'Karim Haddad',
            'email' => 'karim@example.test',
            'phone' => '+33612345678',
            'address' => '5 avenue Hassan II',
            'city' => 'Casablanca',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'category_id' => $category->id,
            'years_experience' => 8,
        ]);

        $register
            ->assertCreated()
            ->assertJsonPath('status', 'pending_verification')
            ->assertJsonPath('data.role', UserRole::Tradesperson->value)
            ->assertJsonPath('data.tradesperson_profile.verification_status', VerificationStatus::Pending->value)
            ->assertJsonPath('data.tradesperson_profile.years_experience', 8)
            ->assertJsonMissingPath('token');

        $userId = $register->json('data.id');
        $this->assertDatabaseHas('tradesperson_profiles', [
            'user_id' => $userId,
            'verification_status' => VerificationStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('tradesperson_services', [
            'category_id' => $category->id,
        ]);

        $otp = OtpCode::query()->where('user_id', $userId)->first();
        $this->assertNotNull($otp);

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'karim@example.test',
            'code' => $otp->code,
        ])
            ->assertOk()
            ->assertJsonPath('data.role', UserRole::Tradesperson->value)
            ->assertJsonStructure(['token']);

        $this->assertNotNull(User::query()->find($userId)?->email_verified_at);
    }

    public function test_wrong_otp_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Lucas Moreau',
            'email' => 'lucas@example.test',
            'password' => 'password12',
            'phone' => '+212600000002',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ])->assertCreated();

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'lucas@example.test',
            'code' => '000000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->assertNull(User::query()->where('email', 'lucas@example.test')->first()?->email_verified_at);
    }

    public function test_expired_otp_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Sofia Rossi',
            'email' => 'sofia@example.test',
            'password' => 'password12',
            'phone' => '+212600000003',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ])->assertCreated();

        $otp = OtpCode::query()->first();
        $this->assertNotNull($otp);
        $otp->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'sofia@example.test',
            'code' => $otp->code,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'The verification code has expired.');
    }

    public function test_login_is_rejected_for_unverified_account(): void
    {
        $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Unverified User',
            'email' => 'unverified@example.test',
            'password' => 'password12',
            'phone' => '+212600000004',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ])->assertCreated();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'unverified@example.test',
            'password' => 'password12',
        ])
            ->assertForbidden()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_verified_user_can_login_and_logout_revokes_token(): void
    {
        $user = User::factory()->client()->create([
            'email' => 'verified@example.test',
            'password' => 'password12',
        ]);
        $user->assignRole(UserRole::Client->value);
        $user->clientProfile()->create([]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'verified@example.test',
            'password' => 'password12',
        ]);

        $login
            ->assertOk()
            ->assertJsonStructure(['token', 'data' => ['role', 'client_profile']]);

        $token = $login->json('token');
        $this->assertNotEmpty($token);
        $this->assertSame(1, PersonalAccessToken::query()->count());

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out.');

        $this->assertSame(0, PersonalAccessToken::query()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertUnauthorized();
    }

    public function test_me_returns_the_authenticated_user_with_their_profile(): void
    {
        $user = User::factory()->tradesperson()->create();
        $user->assignRole(UserRole::Tradesperson->value);
        $user->tradespersonProfile()->create([
            'years_experience' => 5,
            'verification_status' => VerificationStatus::Approved,
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.tradesperson_profile.verification_status', 'approved');
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_otp_can_be_resent_after_cooldown(): void
    {
        $this->postJson('/api/v1/auth/register/client', [
            'name' => 'Resend User',
            'email' => 'resend@example.test',
            'password' => 'password12',
            'phone' => '+212600000005',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ])->assertCreated();

        $this->postJson('/api/v1/auth/otp/resend', [
            'email' => 'resend@example.test',
        ])->assertStatus(429);

        $this->travel(61)->seconds();

        $this->postJson('/api/v1/auth/otp/resend', [
            'email' => 'resend@example.test',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'pending_verification');

        $this->assertSame(2, OtpCode::query()->count());
    }

    public function test_password_can_be_reset_using_logged_token(): void
    {
        $user = User::factory()->client()->create([
            'email' => 'reset@example.test',
            'password' => 'old-password',
        ]);

        $this->postJson('/api/v1/auth/password/forgot', [
            'email' => 'reset@example.test',
        ])->assertOk();

        $row = DB::table('password_reset_tokens')->where('email', 'reset@example.test')->first();
        $this->assertNotNull($row);

        $plain = 'reset-token-for-test';
        DB::table('password_reset_tokens')->where('email', 'reset@example.test')->update([
            'token' => Hash::make($plain),
        ]);

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'reset@example.test',
            'token' => $plain,
            'password' => 'new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
