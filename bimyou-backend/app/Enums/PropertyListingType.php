<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyListingType: string
{
    case Sale = 'sale';
    case Rent = 'rent';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'For sale',
            self::Rent => 'For rent',
        };
    }
}
