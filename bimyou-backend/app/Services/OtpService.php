<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpService
{
    public const EXPIRY_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_VERIFY_ATTEMPTS = 5;

    public function __construct(
        private readonly OtpDeliveryService $delivery,
    ) {}

    public function send(User $user, string $channel): OtpCode
    {
        $this->assertNotThrottled($user);

        $user->otpCodes()
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $otp = $user->otpCodes()->create([
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ]);

        $this->delivery->sendVerificationCode($user, $channel, $otp->code, self::EXPIRY_MINUTES);

        return $otp;
    }

    public function verify(User $user, string $code): OtpCode
    {
        // A 6-digit code must not be brute-forceable: cap wrong guesses per user.
        $attemptKey = 'otp-verify:'.$user->id;

        if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_VERIFY_ATTEMPTS)) {
            throw new TooManyRequestsHttpException(
                RateLimiter::availableIn($attemptKey),
                __('api.otp_too_many_attempts'),
            );
        }

        $otp = $user->otpCodes()
            ->where('code', $code)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $otp instanceof OtpCode) {
            RateLimiter::hit($attemptKey, self::EXPIRY_MINUTES * 60);

            throw ValidationException::withMessages([
                'code' => [__('api.otp_invalid')],
            ]);
        }

        if ($otp->isExpired()) {
            throw ValidationException::withMessages([
                'code' => [__('api.otp_expired')],
            ]);
        }

        RateLimiter::clear($attemptKey);
        $otp->markConsumed();

        return $otp;
    }

    private function assertNotThrottled(User $user): void
    {
        $recent = $user->otpCodes()
            ->where('created_at', '>=', now()->subSeconds(self::RESEND_COOLDOWN_SECONDS))
            ->exists();

        if ($recent) {
            throw new TooManyRequestsHttpException(
                self::RESEND_COOLDOWN_SECONDS,
                __('api.otp_wait'),
            );
        }
    }
}
