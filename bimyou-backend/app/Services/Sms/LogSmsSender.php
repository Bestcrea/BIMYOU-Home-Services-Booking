<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Services\OtpDeliveryException;
use Illuminate\Support\Facades\Log;

/**
 * Development only: writes the message (which contains the code) to the
 * dedicated otp log. Refuses to run in production.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        if (app()->environment('production')) {
            throw new OtpDeliveryException('The log SMS driver must not be used in production.');
        }

        Log::channel('otp')->info('BIMYON SMS (development log driver)', [
            'phone' => $phone,
            'message' => $message,
        ]);
    }
}
