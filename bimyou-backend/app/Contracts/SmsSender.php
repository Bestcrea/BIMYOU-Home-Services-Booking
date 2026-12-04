<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\OtpDeliveryException;

/**
 * Sends a text message. BIMYON does not bundle an SMS provider: implement this
 * interface for the provider you choose (credentials come from .env) and
 * register the class in config('bimyou.sms.drivers').
 */
interface SmsSender
{
    /**
     * @throws OtpDeliveryException when the message cannot be delivered
     */
    public function send(string $phone, string $message): void;
}
