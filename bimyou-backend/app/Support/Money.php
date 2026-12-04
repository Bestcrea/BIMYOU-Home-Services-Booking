<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    /**
     * Formats an amount held in minor units. Without a currency the display
     * currency is used (Moroccan dirham, written "DH": "1 200 DH", or
     * "1 200.50 DH" when there are cents).
     */
    public static function format(int $minorUnits, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?? PublicSite::currency());
        $amount = number_format($minorUnits / 100, 2, '.', ' ');

        return match ($currency) {
            'EUR' => "€{$amount}",
            'MAD', 'DH' => number_format($minorUnits / 100, $minorUnits % 100 === 0 ? 0 : 2, '.', ' ')."\u{00A0}DH",
            default => "{$amount} {$currency}",
        };
    }
}
