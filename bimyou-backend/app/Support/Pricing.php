<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The single place where the BIMYON commission is computed.
 *
 * The professional types a base price. The platform adds its commission
 * (10 % by default) on top; the client pays the total and the professional
 * receives exactly the base price. Every screen, API resource, booking and
 * payment goes through this class so the commission is never applied twice
 * and never differs from one place to another.
 *
 * All amounts are integers in minor units.
 */
final class Pricing
{
    public static function pct(): float
    {
        return (float) config('bimyou.platform_fee_pct', 10);
    }

    /**
     * Commission of the real estate branch (agents and listings), in percent.
     * It never mixes with the services commission above.
     */
    public static function realEstatePct(): float
    {
        return (float) config('bimyou.real_estate_fee_pct', 1);
    }

    public static function commission(int $base): int
    {
        return (int) round($base * self::pct() / 100);
    }

    public static function total(int $base): int
    {
        return $base + self::commission($base);
    }

    /**
     * Base price behind a total that already includes the commission (used
     * when a payment is recorded from what the provider actually charged).
     */
    public static function baseFromTotal(int $total): int
    {
        return (int) round($total / (1 + self::pct() / 100));
    }

    /**
     * @return array{base_price: int, commission: int, total_price: int, commission_pct: float}
     */
    public static function breakdown(int $base): array
    {
        return [
            'base_price' => $base,
            'commission' => self::commission($base),
            'total_price' => self::total($base),
            'commission_pct' => self::pct(),
        ];
    }
}
