<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The only place that turns a one-time code / reset token into a message on
 * its way to a person. Email goes through the Laravel mailer (MAIL_*), SMS
 * through the configured SmsSender driver (BIMYOU_SMS_DRIVER).
 *
 * Codes are never written to the application log in production. Outside
 * production they are only logged when BIMYOU_LOG_OTP_CODES is true (default:
 * local and testing environments).
 */
class OtpDeliveryService
{
    public function sendVerificationCode(User $user, string $channel, string $code, int $expiresInMinutes): void
    {
        $this->deliver(
            $user,
            $channel,
            __('api.otp_verification_subject'),
            __('api.otp_verification_message', [
                'code' => $code,
                'expires' => trans_choice('api.minutes', $expiresInMinutes),
            ]),
            $code,
        );
    }

    public function sendPasswordResetCode(User $user, string $identifier, string $code, int $expiresInMinutes): void
    {
        $channel = str_contains($identifier, '@') ? 'email' : 'phone';

        $this->deliver(
            $user,
            $channel,
            __('api.password_reset_subject'),
            __('api.password_reset_message', [
                'code' => $code,
                'expires' => trans_choice('api.minutes', $expiresInMinutes),
            ]),
            $code,
            $identifier,
        );
    }

    /**
     * Fails loudly when a channel cannot deliver at all (e-mail switched off
     * until a real mailbox exists, SMS without a provider). Callers check this
     * BEFORE looking anyone up, so the answer never depends on the account.
     */
    public function assertAvailable(string $channel): void
    {
        if ($channel === 'phone') {
            $this->sms();

            if ((string) config('bimyou.sms.driver') === 'disabled') {
                throw new OtpDeliveryException('SMS delivery is not configured.');
            }

            return;
        }

        if (! config('bimyou.email.enabled')) {
            throw new OtpDeliveryException('E-mail delivery is not enabled yet.');
        }
    }

    private function deliver(User $user, string $channel, string $subject, string $message, string $code, ?string $destination = null): void
    {
        if ($channel === 'phone') {
            $phone = $destination ?? $user->phone;

            if (blank($phone)) {
                return;
            }

            $this->sms()->send((string) $phone, $message);
        } else {
            $email = $destination ?? $user->email;

            if (blank($email)) {
                return;
            }

            $this->assertAvailable('email');

            try {
                Mail::raw($message, fn ($mail) => $mail->to($email)->subject($subject));
            } catch (Throwable $e) {
                // Never pretend a code was sent: report the failure to the caller.
                Log::warning('Could not send a verification email.', [
                    'user_id' => $user->id,
                    'error' => $e::class,
                    'reason' => mb_substr($e->getMessage(), 0, 300),
                ]);

                throw new OtpDeliveryException('The e-mail could not be sent.', 0, $e);
            }
        }

        if (config('bimyou.otp.log_codes')) {
            Log::channel('otp')->info('BIMYON code issued (development logging enabled)', [
                'user_id' => $user->id,
                'channel' => $channel,
                'code' => $code,
            ]);
        }
    }

    private function sms(): SmsSender
    {
        $driver = (string) config('bimyou.sms.driver', 'disabled');
        $class = config('bimyou.sms.drivers.'.$driver);

        if (! is_string($class) || ! is_subclass_of($class, SmsSender::class)) {
            throw new OtpDeliveryException('Unknown SMS driver ['.$driver.'].');
        }

        return app($class);
    }
}
