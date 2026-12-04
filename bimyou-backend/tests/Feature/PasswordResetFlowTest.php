<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpDeliveryException;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The three-step reset (e-mail, code, new password) on the API and the website,
 * and the honest behaviour while e-mail delivery is unavailable.
 */
class PasswordResetFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
    }

    private function emailedCode(): string
    {
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $body = (string) $messages->last()->getOriginalMessage()->getTextBody();

        $this->assertSame(1, preg_match('/code is (\d{6})\b/', $body, $matches), 'a 6-digit code is e-mailed');

        return $matches[1];
    }

    public function test_api_three_step_reset_works_and_the_code_is_single_use(): void
    {
        $user = User::factory()->client()->create(['email' => 'flow@example.test', 'password' => 'old-password']);
        $user->createToken('old-device');

        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'flow@example.test'])->assertOk();
        $code = $this->emailedCode();

        $verify = $this->postJson('/api/v1/auth/password/verify', ['email' => 'flow@example.test', 'code' => $code])
            ->assertOk()
            ->assertJsonStructure(['message', 'reset_token']);
        $resetToken = $verify->json('reset_token');

        // The code is burned by the verification.
        $this->postJson('/api/v1/auth/password/verify', ['email' => 'flow@example.test', 'code' => $code])
            ->assertUnprocessable();

        // The new password needs the confirmation.
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'flow@example.test',
            'reset_token' => $resetToken,
            'password' => 'brand-new-pass1',
        ])->assertUnprocessable()->assertJsonValidationErrors('password_confirmation');

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'flow@example.test',
            'reset_token' => $resetToken,
            'password' => 'brand-new-pass1',
            'password_confirmation' => 'brand-new-pass1',
        ])->assertOk();

        $this->assertTrue(Hash::check('brand-new-pass1', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        // The reset token cannot be used twice.
        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'flow@example.test',
            'reset_token' => $resetToken,
            'password' => 'another-pass12',
            'password_confirmation' => 'another-pass12',
        ])->assertUnprocessable();
    }

    public function test_api_codes_have_six_digits_and_wrong_guesses_are_capped(): void
    {
        User::factory()->client()->create(['email' => 'cap2@example.test']);
        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'cap2@example.test'])->assertOk();
        $code = $this->emailedCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/password/verify', ['email' => 'cap2@example.test', 'code' => $wrong])
                ->assertUnprocessable();
        }

        // Locked: even the right code is refused until a new one is requested.
        $this->postJson('/api/v1/auth/password/verify', ['email' => 'cap2@example.test', 'code' => $code])
            ->assertStatus(429);
    }

    public function test_api_never_reveals_whether_an_account_exists(): void
    {
        User::factory()->client()->create(['email' => 'real@example.test']);

        $known = $this->postJson('/api/v1/auth/password/forgot', ['email' => 'real@example.test']);
        $unknown = $this->postJson('/api/v1/auth/password/forgot', ['email' => 'ghost@example.test']);
        $this->assertSame($known->json(), $unknown->json());

        $wrongForKnown = $this->postJson('/api/v1/auth/password/verify', ['email' => 'real@example.test', 'code' => '123456']);
        $wrongForUnknown = $this->postJson('/api/v1/auth/password/verify', ['email' => 'ghost@example.test', 'code' => '123456']);
        $this->assertSame($wrongForKnown->status(), $wrongForUnknown->status());
        $this->assertSame($wrongForKnown->json(), $wrongForUnknown->json());

        $resetKnown = $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'real@example.test', 'reset_token' => 'nope', 'password' => 'brand-new-pass1', 'password_confirmation' => 'brand-new-pass1',
        ]);
        $resetUnknown = $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'ghost@example.test', 'reset_token' => 'nope', 'password' => 'brand-new-pass1', 'password_confirmation' => 'brand-new-pass1',
        ]);
        $this->assertSame($resetKnown->status(), $resetUnknown->status());
        $this->assertSame($resetKnown->json(), $resetUnknown->json());
    }

    public function test_older_app_versions_can_still_reset_with_the_code_alone(): void
    {
        $user = User::factory()->client()->create(['email' => 'legacy@example.test', 'password' => 'old-password']);

        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'legacy@example.test'])->assertOk();

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'legacy@example.test',
            'token' => $this->emailedCode(),
            'password' => 'brand-new-pass1',
        ])->assertOk();

        $this->assertTrue(Hash::check('brand-new-pass1', $user->fresh()->password));
    }

    public function test_when_email_is_not_enabled_nothing_is_claimed_to_be_sent(): void
    {
        config(['bimyou.email.enabled' => false]);
        User::factory()->client()->create(['email' => 'wait@example.test']);

        foreach (['wait@example.test', 'ghost@example.test'] as $email) {
            $this->postJson('/api/v1/auth/password/forgot', ['email' => $email])
                ->assertStatus(503)
                ->assertJsonPath('message', 'We could not send your verification code right now. Please try again later or use another contact method.');
        }

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        $this->from(route('password.request'))
            ->post(route('password.email'), ['contact' => 'wait@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('contact')
            ->assertSessionMissing('status');
    }

    public function test_a_mail_transport_failure_leaves_no_usable_code_behind(): void
    {
        $user = User::factory()->client()->create(['email' => 'smtpdown@example.test']);

        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('SMTP connection closed'));

        $service = app(\App\Services\PasswordResetService::class);

        try {
            $service->send($user, 'smtpdown@example.test');
            $this->fail('The delivery failure must reach the caller.');
        } catch (OtpDeliveryException) {
            $this->assertSame(0, DB::table('password_reset_tokens')->count());
        }
    }

    public function test_website_three_step_reset(): void
    {
        $user = User::factory()->client()->create(['email' => 'web3@example.test']);

        $this->post(route('password.email'), ['contact' => 'web3@example.test'])
            ->assertRedirect(route('password.reset.show'));
        $code = $this->emailedCode();

        // The new-password screen is closed until the code has been verified.
        $this->get(route('password.new.show'))->assertRedirect(route('password.request'));

        $this->from(route('password.reset.show'))
            ->post(route('password.verify'), ['contact' => 'web3@example.test', 'code' => '000000' === $code ? '111111' : '000000'])
            ->assertRedirect(route('password.reset.show'))
            ->assertSessionHasErrors('code');

        $this->post(route('password.verify'), ['contact' => 'web3@example.test', 'code' => $code])
            ->assertRedirect(route('password.new.show'));

        $this->get(route('password.new.show'))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee('autocomplete="new-password"', false);

        $this->from(route('password.new.show'))
            ->post(route('password.update'), ['password' => 'brand-new-pass1', 'password_confirmation' => 'different-pass1'])
            ->assertSessionHasErrors('password');

        $this->post(route('password.update'), ['password' => 'brand-new-pass1', 'password_confirmation' => 'brand-new-pass1'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password has been reset.');

        $this->assertTrue(Hash::check('brand-new-pass1', $user->fresh()->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        // Nothing is left to reuse.
        $this->get(route('password.new.show'))->assertRedirect(route('password.request'));
    }
}
