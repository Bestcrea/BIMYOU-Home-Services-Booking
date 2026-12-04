<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Connection;

class Haversine
{
    public const EARTH_RADIUS_KM = 6371.0;

    /**
     * SQL expression for distance in km from a point to two numeric columns.
     *
     * Bindings must be passed in this order: lat, lng, lat.
     */
    public static function sql(string $latColumn, string $lngColumn): string
    {
        $radius = self::EARTH_RADIUS_KM;

        return "({$radius} * acos("
            ."cos(radians(?)) * cos(radians({$latColumn})) * cos(radians({$lngColumn}) - radians(?))"
            ." + sin(radians(?)) * sin(radians({$latColumn}))"
            .'))';
    }

    /**
     * @return list<float>
     */
    public static function bindings(float $lat, float $lng): array
    {
        return [$lat, $lng, $lat];
    }

    /**
     * SQLite has no trig functions; register PHP stand-ins for tests and local sqlite.
     */
    public static function registerSqliteFunctions(Connection $connection): void
    {
        if ($connection->getDriverName() !== 'sqlite') {
            return;
        }

        $pdo = $connection->getPdo();

        $pdo->sqliteCreateFunction('acos', static function (mixed $value): float {
            return acos(max(-1.0, min(1.0, (float) $value)));
        }, 1);
        $pdo->sqliteCreateFunction('cos', static fn (mixed $value): float => cos((float) $value), 1);
        $pdo->sqliteCreateFunction('sin', static fn (mixed $value): float => sin((float) $value), 1);
        $pdo->sqliteCreateFunction('radians', static fn (mixed $value): float => deg2rad((float) $value), 1);
    }
}
