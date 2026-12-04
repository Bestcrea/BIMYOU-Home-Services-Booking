<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Services\OtpDeliveryException;

/**
 * Production default until an SMS provider is configured: phone codes cannot
 * be delivered, so fail loudly instead of pretending they were sent.
 */
class DisabledSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        throw new OtpDeliveryException('SMS delivery is not configured.');
    }
}
