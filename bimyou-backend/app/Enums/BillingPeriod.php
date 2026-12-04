<?php

declare(strict_types=1);

namespace App\Enums;

enum BillingPeriod: string
{
    case Monthly = 'month';
    case Yearly = 'year';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'per month',
            self::Yearly => 'per year',
            self::OneTime => 'one-time',
        };
    }
}
