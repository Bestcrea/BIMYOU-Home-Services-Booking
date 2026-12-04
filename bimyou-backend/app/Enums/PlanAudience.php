<?php

declare(strict_types=1);

namespace App\Enums;

enum PlanAudience: string
{
    case Client = 'client';
    case Professional = 'professional';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'For clients',
            self::Professional => 'For tradespeople',
            self::Business => 'For businesses',
        };
    }
}
