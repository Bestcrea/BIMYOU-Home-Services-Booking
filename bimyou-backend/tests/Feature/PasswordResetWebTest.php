<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetWebTest extends TestCase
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

    public function test_forgot_password_page_loads_and_login_links_to_it(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee('Send reset code');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'), false)
            ->assertSee('Forgot your password?');
    }

    public function test_reset_page_loads(): void
    {
        $this->get(route('password.reset.show'))
            ->assertOk()
            ->assertSee('autocomplete="one-time-code"', false)
            ->assertDontSee('autocomplete="new-password"', false);
    }

    public function test_signed_in_users_are_redirected_away_from_the_reset_pages(): void
    {
        $user = User::factory()->client()->create();

        $this->actingAs($user)->get(route('password.request'))->assertRedirect();
        $this->actingAs($user)->get(route('password.reset.show'))->assertRedirect();
    }

    public function test_code_is_emailed_and_the_visitor_is_sent_to_the_reset_page(): void
    {
        $user = User::factory()->client()->create(['email' => 'amina@example.test']);

        $this->post(route('password.email'), ['contact' => 'amina@example.test'])
            ->assertRedirect(route('password.reset.show'))
            ->assertSessionHas('status', 'If an account exists for that contact, a reset code has been sent.')
            ->assertSessionHas('password_reset_contact', 'amina@example.test');

        $this->assertNotNull($this->emailedCode());
        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', $user->email)->count());
    }

    public function test_unknown_contact_gets_the_same_answer_and_no_email(): void
    {
        $this->post(route('password.email'), ['contact' => 'nobody@example.test'])
            ->assertRedirect(route('password.reset.show'))
            ->assertSessionHas('status', 'If an account exists for that contact, a reset code has been sent.');

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_phone_contact_without_an_sms_provider_gets_the_same_honest_error_for_everyone(): void
    {
        config(['bimyou.sms.driver' => 'disabled']);

        User::factory()->tradesperson()->phoneOnly()->create(['phone' => '+33611111111']);

        foreach (['+33611111111', '+33600000000'] as $phone) {
            $this->from(route('password.request'))
                ->post(route('password.email'), ['contact' => $phone])
                ->assertRedirect(route('password.request'))
                ->assertSessionHasErrors(['contact' => 'We could not send your verification code right now. Please try again later or use another contact method.']);
        }
    }

    public function test_malformed_email_is_rejected(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['contact' => 'not@valid@email'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('contact');

        $this->from(route('password.request'))
            ->post(route('password.email'), ['contact' => ''])
            ->assertSessionHasErrors('contact');
    }

    public function test_wrong_code_is_rejected_and_the_password_is_unchanged(): void
    {
        $user = User::factory()->client()->create(['email' => 'amina@example.test']);
        $this->post(route('password.email'), ['contact' => 'amina@example.test']);

        $this->from(route('password.reset.show'))
            ->post(route('password.update'), [
                'contact' => 'amina@example.test',
                'code' => 'WRONGCODE1',
                'password' => 'brand-new-pass1',
                'password_confirmation' => 'brand-new-pass1',
            ])
            ->assertRedirect(route('password.reset.show'))
            ->assertSessionHasErrors('code');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertSame(1, DB::table('password_reset_tokens')->count());
    }

    public function test_unknown_contact_gets_the_wrong_code_error(): void
    {
        $this->from(route('password.reset.show'))
            ->post(route('password.update'), [
                'contact' => 'nobody@example.test',
                'code' => 'ABCDEFGHJK',
                'password' => 'brand-new-pass1',
                'password_confirmation' => 'brand-new-pass1',
            ])
            ->assertRedirect(route('password.reset.show'))
            ->assertSessionHasErrors(['code' => 'The password reset token is invalid.']);
    }

    public function test_password_must_be_confirmed_and_long_enough(): void
    {
        $user = User::factory()->client()->create(['email' => 'amina@example.test']);
        $this->post(route('password.email'), ['contact' => 'amina@example.test']);
        $code = $this->emailedCode();

        $this->post(route('password.update'), [
            'contact' => 'amina@example.test',
            'code' => $code,
            'password' => 'brand-new-pass1',
            'password_confirmation' => 'different-pass-2',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'contact' => 'amina@example.test',
            'code' => $code,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_with_the_emailed_code_changes_the_password_and_signs_everything_out(): void
    {
        $user = User::factory()->client()->create(['email' => 'amina@example.test']);
        $user->createToken('mobile');
        $oldRememberToken = $user->remember_token;

        $this->post(route('password.email'), ['contact' => 'amina@example.test'])
            ->assertRedirect(route('password.reset.show'));
        $code = $this->emailedCode();
        $this->assertNotNull($code);

        $this->post(route('password.update'), [
            'contact' => 'amina@example.test',
            'code' => $code,
            'password' => 'brand-new-pass1',
            'password_confirmation' => 'brand-new-pass1',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password has been reset.')
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check('brand-new-pass1', $user->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNotSame($oldRememberToken, $user->remember_token);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
        $this->assertGuest();

        // The new password signs in on the web; the old one does not.
        $this->post('/login', ['email' => 'amina@example.test', 'password' => 'password'])
            ->assertSessionHasErrors();
        $this->post('/login', ['email' => 'amina@example.test', 'password' => 'brand-new-pass1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_code_is_accepted_in_lower_case_and_with_spaces_around_it(): void
    {
        $user = User::factory()->client()->create(['email' => 'amina@example.test']);
        $this->post(route('password.email'), ['contact' => 'amina@example.test']);
        $code = $this->emailedCode();

        $this->post(route('password.update'), [
            'contact' => ' amina@example.test ',
            'code' => ' '.strtolower((string) $code).' ',
            'password' => 'brand-new-pass1',
            'password_confirmation' => 'brand-new-pass1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-pass1', $user->fresh()->password));
    }

    public function test_too_many_wrong_codes_lock_the_reset_even_for_the_right_code(): void
    {
        $user = User::factory()->client()->create(['email' => 'amina@example.test']);
        $this->post(route('password.email'), ['contact' => 'amina@example.test']);
        $code = $this->emailedCode();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.update'), [
                'contact' => 'amina@example.test',
                'code' => 'WRONGCODE'.$i,
                'password' => 'brand-new-pass1',
                'password_confirmation' => 'brand-new-pass1',
            ])->assertSessionHasErrors('code');
        }

        $this->post(route('password.update'), [
            'contact' => 'amina@example.test',
            'code' => $code,
            'password' => 'brand-new-pass1',
            'password_confirmation' => 'brand-new-pass1',
        ])->assertSessionHasErrors(['code' => 'Too many incorrect codes. Please request a new reset code.']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    /**
     * The reset code found in the last email sent through the array mailer.
     */
    private function emailedCode(): ?string
    {
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();

        if ($messages->isEmpty()) {
            return null;
        }

        $body = $messages->last()->getOriginalMessage()->getTextBody();

        return preg_match('/reset code is (\d{6})\b/', (string) $body, $matches) === 1 ? $matches[1] : null;
    }
}
