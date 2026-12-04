<?php

declare(strict_types=1);

namespace App\Payments;

final readonly class PaymentResult
{
    public function __construct(
        public bool $successful,
        public ?string $providerRef = null,
        public ?string $message = null,
    ) {}

    public static function success(string $providerRef): self
    {
        return new self(successful: true, providerRef: $providerRef);
    }

    public static function failure(string $message): self
    {
        return new self(successful: false, message: $message);
    }
}
