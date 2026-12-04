<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpDeliveryException;
use App\Services\OtpService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class OtpDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_email_codes_are_sent_through_the_mailer(): void
    {
        $user = User::factory()->client()->create(['email' => 'mail@example.test']);

        $otp = app(OtpService::class)->send($user, 'email');

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString($otp->code, $messages->first()->getOriginalMessage()->getTextBody());
    }

    public function test_codes_are_never_logged_when_code_logging_is_off(): void
    {
        config(['bimyou.otp.log_codes' => false]);
        Log::spy();

        $user = User::factory()->client()->create(['email' => 'quiet@example.test']);
        app(OtpService::class)->send($user, 'email');

        Log::shouldNotHaveReceived('channel');
    }

    public function test_phone_codes_fail_loudly_when_no_sms_provider_is_configured(): void
    {
        config(['bimyou.sms.driver' => 'disabled']);

        $user = User::factory()->client()->create(['phone' => '+33611111111']);

        $this->expectException(OtpDeliveryException::class);
        app(OtpService::class)->send($user, 'phone');
    }

    public function test_registering_returns_503_and_creates_no_account_when_email_is_not_enabled(): void
    {
        config(['bimyou.email.enabled' => false]);

        $this->postJson('/api/v1/auth/register/client', [
            'name' => 'No Mail Yet',
            'email' => 'nomail@example.test',
            'phone' => '+33622222222',
            'address' => '12 rue des Orangers',
            'city' => 'Casablanca',
            'password' => 'password12',
            'password_confirmation' => 'password12',
            'privacy_consent' => true,
        ])->assertStatus(503);

        $this->assertSame(0, User::query()->where('email', 'nomail@example.test')->count());
    }

    public function test_the_log_sms_driver_works_outside_production(): void
    {
        config(['bimyou.sms.driver' => 'log']);

        $user = User::factory()->client()->create(['phone' => '+33633333333']);

        $otp = app(OtpService::class)->send($user, 'phone');

        $this->assertNotNull($otp->id);
    }

    public function test_an_unknown_sms_driver_is_rejected(): void
    {
        config(['bimyou.sms.driver' => 'carrier-pigeon']);

        $user = User::factory()->client()->create(['phone' => '+33644444444']);

        $this->expectException(OtpDeliveryException::class);
        app(OtpService::class)->send($user, 'phone');
    }

    public function test_forgot_password_gives_the_same_honest_503_for_every_contact_when_delivery_is_unavailable(): void
    {
        config(['bimyou.sms.driver' => 'disabled']);
        User::factory()->client()->create(['phone' => '+33655555555']);

        $existing = $this->postJson('/api/v1/auth/password/forgot', ['phone' => '+33655555555']);
        $unknown = $this->postJson('/api/v1/auth/password/forgot', ['phone' => '+33600000000']);

        $existing->assertStatus(503);
        $unknown->assertStatus(503);
        $this->assertSame($existing->json('message'), $unknown->json('message'));
    }

    public function test_password_reset_codes_are_short_attempt_limited_and_sign_out_old_tokens(): void
    {
        $user = User::factory()->client()->create(['email' => 'reset2@example.test', 'password' => 'old-password']);
        $user->createToken('old-device');

        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'reset2@example.test'])->assertOk();

        $row = DB::table('password_reset_tokens')->where('email', 'reset2@example.test')->first();
        $this->assertNotNull($row);

        // Wrong codes are capped.
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/password/reset', [
                'email' => 'reset2@example.test',
                'token' => 'WRONGCODE'.$i,
                'password' => 'new-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'reset2@example.test',
            'token' => 'WRONGCODE9',
            'password' => 'new-password',
        ])->assertStatus(429);

        // A fresh code resets the counter and the reset signs every device out.
        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'reset2@example.test'])->assertOk();
        DB::table('password_reset_tokens')->where('email', 'reset2@example.test')->update([
            'token' => Hash::make('ABCDEFGHJK'),
        ]);

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'reset2@example.test',
            'token' => ' abcdefghjk ',
            'password' => 'new-password',
        ])->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_otp_verification_cap_still_applies(): void
    {
        $user = User::factory()->client()->create(['email' => 'cap@example.test']);
        $service = app(OtpService::class);
        $otp = $service->send($user, 'email');
        $wrong = $otp->code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < OtpService::MAX_VERIFY_ATTEMPTS; $i++) {
            try {
                $service->verify($user, $wrong);
            } catch (ValidationException) {
            }
        }

        $this->expectException(TooManyRequestsHttpException::class);
        $service->verify($user, $otp->code);
    }
}
