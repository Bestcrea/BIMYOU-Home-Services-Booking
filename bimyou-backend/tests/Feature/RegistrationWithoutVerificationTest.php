<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The default behaviour: no e-mail / OTP verification anywhere. Sign-up creates
 * the account and signs the person in; sign-in is e-mail + password only.
 */
class RegistrationWithoutVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        config(['bimyou.verification.required' => false]);
    }

    /**
     * @return array<string, mixed>
     */
    private function clientPayload(): array
    {
        return [
            'name' => 'Amina Benali',
            'email' => 'amina@example.test',
            'phone' => '+212600000001',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ];
    }

    public function test_client_sign_up_returns_a_token_and_the_account_works_immediately(): void
    {
        $response = $this->postJson('/api/v1/auth/register/client', $this->clientPayload())
            ->assertCreated()
            ->assertJsonStructure(['message', 'token', 'token_type', 'data' => ['id', 'email']])
            ->assertJsonPath('data.email', 'amina@example.test');

        $token = $response->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'amina@example.test');

        $user = User::query()->where('email', 'amina@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at, 'nothing is claimed to be verified');
        $this->assertNotNull($user->privacy_consent_at);
        $this->assertSame(0, OtpCode::query()->count(), 'no code is created');
        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages(), 'no e-mail is sent');
    }

    public function test_sign_in_is_email_and_password_only(): void
    {
        $this->postJson('/api/v1/auth/register/client', $this->clientPayload())->assertCreated();

        $this->postJson('/api/v1/auth/login', ['email' => 'amina@example.test', 'password' => 'password12'])
            ->assertOk()
            ->assertJsonStructure(['token', 'data' => ['id']]);

        $this->postJson('/api/v1/auth/login', ['email' => 'amina@example.test', 'password' => 'wrong-password'])
            ->assertUnprocessable();
    }

    public function test_professional_sign_up_also_returns_a_token_and_can_work_at_once(): void
    {
        $category = ServiceCategory::factory()->create();

        $response = $this->postJson('/api/v1/auth/register/tradesperson', [
            'name' => 'Karim Idrissi',
            'email' => 'karim@example.test',
            'phone' => '+212600000002',
            'address' => '5 avenue Hassan II',
            'city' => 'Rabat',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'years_experience' => 8,
            'services' => [[
                'category_id' => $category->id,
                'price_type' => 'quote',
                'description' => 'Plumbing repairs',
                'address' => '5 avenue Hassan II',
                'city' => 'Rabat',
            ]],
        ])->assertCreated()->assertJsonStructure(['token', 'data' => ['id']]);

        $user = User::query()->where('email', 'karim@example.test')->firstOrFail();
        // No documents and no review: the professional works straight away.
        $this->assertSame('approved', $user->tradespersonProfile?->verification_status->value);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_the_one_time_code_endpoints_are_closed(): void
    {
        $this->postJson('/api/v1/auth/otp/verify', ['email' => 'a@example.test', 'code' => '123456'])->assertNotFound();
        $this->postJson('/api/v1/auth/otp/resend', ['email' => 'a@example.test'])->assertNotFound();
    }

    public function test_sign_up_still_enforces_every_rule(): void
    {
        $this->postJson('/api/v1/auth/register/client', array_merge($this->clientPayload(), ['password_confirmation' => 'different']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password_confirmation');

        $data = $this->clientPayload();
        unset($data['privacy_consent']);
        $this->postJson('/api/v1/auth/register/client', $data)->assertUnprocessable();

        $this->postJson('/api/v1/auth/register/client', $this->clientPayload())->assertCreated();
        $this->postJson('/api/v1/auth/register/client', array_merge($this->clientPayload(), ['phone' => '+212600000009']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_a_client_sign_up_cannot_choose_its_role(): void
    {
        $this->postJson('/api/v1/auth/register/client', $this->clientPayload() + ['role' => 'admin'])->assertCreated();

        $user = User::query()->where('email', 'amina@example.test')->firstOrFail();
        $this->assertSame('client', $user->role->value);
        $this->assertFalse($user->hasRole('admin'));
    }
}
