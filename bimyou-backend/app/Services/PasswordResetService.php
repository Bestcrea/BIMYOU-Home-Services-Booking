<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Password reset in three steps:
 *
 *  1. send()   – a 6-digit code is e-mailed (stored hashed, 15 minutes).
 *  2. verify() – the code is checked on its own screen; if right, it is burned
 *                and replaced by a one-time reset token (same row, 15 minutes).
 *  3. reset()  – the reset token (or, for older app versions, the code itself)
 *                sets the new password and is deleted.
 *
 * Wrong guesses (code or token) share one counter per contact, capped at
 * MAX_ATTEMPTS; a new code clears it.
 */
class PasswordResetService
{
    public const EXPIRY_MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    public const CODE_LENGTH = 6;

    public function __construct(
        private readonly OtpDeliveryService $delivery,
    ) {}

    /**
     * Throws when the channel cannot deliver at all. Call it BEFORE looking the
     * account up so the answer is the same for every contact.
     */
    public function assertDeliverable(string $identifier): void
    {
        $this->delivery->assertAvailable(str_contains($identifier, '@') ? 'email' : 'phone');
    }

    public function send(User $user, string $identifier): void
    {
        $plain = $this->generateCode();

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $identifier],
            [
                'token' => Hash::make($plain),
                'created_at' => now(),
            ],
        );

        RateLimiter::clear($this->attemptKey($identifier));

        try {
            $this->delivery->sendPasswordResetCode($user, $identifier, $plain, self::EXPIRY_MINUTES);
        } catch (OtpDeliveryException $e) {
            // No code reached the person: do not leave a usable one behind.
            DB::table('password_reset_tokens')->where('email', $identifier)->delete();

            throw $e;
        }
    }

    /**
     * Step 2: checks the code and returns a one-time reset token for step 3.
     *
     * @throws ValidationException    wrong or expired code (field `token`)
     * @throws TooManyRequestsHttpException
     */
    public function verify(string $identifier, string $code): string
    {
        $this->assertTokenValid($identifier, $code);

        $resetToken = Str::random(48);

        DB::table('password_reset_tokens')->where('email', $identifier)->update([
            'token' => Hash::make($resetToken),
            'created_at' => now(),
        ]);

        return $resetToken;
    }

    public function reset(User $user, string $identifier, string $token, string $password): void
    {
        $this->assertTokenValid($identifier, $token);

        $user->forceFill(['password' => $password])->save();

        // Anyone holding an old token (a stolen phone, say) is signed out.
        $user->tokens()->delete();

        DB::table('password_reset_tokens')->where('email', $identifier)->delete();
        RateLimiter::clear($this->attemptKey($identifier));
    }

    /**
     * @throws ValidationException
     * @throws TooManyRequestsHttpException
     */
    private function assertTokenValid(string $identifier, string $token): void
    {
        // A short, typeable code must not be brute-forceable.
        $attemptKey = $this->attemptKey($identifier);

        if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_ATTEMPTS)) {
            throw new TooManyRequestsHttpException(
                RateLimiter::availableIn($attemptKey),
                __('api.reset_too_many_attempts'),
            );
        }

        $row = DB::table('password_reset_tokens')->where('email', $identifier)->first();

        $token = trim($token);

        if ($row === null || ! (Hash::check($token, $row->token) || Hash::check(Str::upper($token), $row->token))) {
            RateLimiter::hit($attemptKey, self::EXPIRY_MINUTES * 60);

            throw ValidationException::withMessages([
                'token' => [__('api.reset_token_invalid')],
            ]);
        }

        if ($row->created_at === null || now()->subMinutes(self::EXPIRY_MINUTES)->gt($row->created_at)) {
            throw ValidationException::withMessages([
                'token' => [__('api.reset_token_expired')],
            ]);
        }
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 10 ** self::CODE_LENGTH - 1), self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }

    private function attemptKey(string $identifier): string
    {
        return 'password-reset:'.Str::lower($identifier);
    }
}
