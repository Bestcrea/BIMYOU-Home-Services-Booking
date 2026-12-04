<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClientConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Amina Benali',
            'email' => 'amina@example.test',
            'phone' => '+212612345678',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ], $overrides);
    }

    public function test_registration_without_consent_is_rejected(): void
    {
        $data = $this->payload();
        unset($data['privacy_consent']);

        $this->postJson('/api/v1/auth/register/client', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['privacy_consent']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_with_consent_refused_is_rejected(): void
    {
        foreach ([false, 'false', 0, '0', 'no', null] as $value) {
            $this->postJson('/api/v1/auth/register/client', $this->payload(['privacy_consent' => $value]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['privacy_consent']);
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_consent_is_recorded_with_a_server_side_timestamp(): void
    {
        Carbon::setTestNow('2026-11-23 20:00:00');

        $this->postJson('/api/v1/auth/register/client', $this->payload([
            // A client-supplied date must never be trusted.
            'privacy_consent_at' => '1999-01-01 00:00:00',
        ]))->assertCreated();

        $user = User::query()->where('email', 'amina@example.test')->firstOrFail();

        $this->assertNotNull($user->privacy_consent_at);
        $this->assertTrue($user->privacy_consent_at->equalTo(Carbon::parse('2026-11-23 20:00:00')));

        Carbon::setTestNow();
    }

    public function test_consent_error_message_follows_the_request_language(): void
    {
        $messages = [
            'en' => 'You must accept the processing of your personal data',
            'fr' => 'Vous devez accepter le traitement de vos données personnelles',
            'ar' => 'يجب عليك الموافقة على معالجة بياناتك الشخصية',
        ];

        foreach ($messages as $locale => $expected) {
            $data = $this->payload();
            unset($data['privacy_consent']);

            $response = $this->withHeaders(['Accept-Language' => $locale])
                ->postJson('/api/v1/auth/register/client', $data)
                ->assertUnprocessable();

            $this->assertStringContainsString($expected, $response->json('errors.privacy_consent.0'));
        }
    }
}
