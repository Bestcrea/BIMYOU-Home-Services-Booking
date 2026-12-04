<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Geometry for the dashboard's inline SVG charts (no JavaScript, no external
 * library): every function returns plain numbers and path strings.
 */
final class ChartSvg
{
    /**
     * @param  list<int|float>  $values
     * @return array{line: string, area: string, points: list<array{x: float, y: float, v: int|float}>, max: int|float}
     */
    public static function line(array $values, float $width = 600, float $height = 200, float $top = 14, float $bottom = 10): array
    {
        $count = count($values);
        $max = max(1, $count > 0 ? max($values) : 1);
        $step = $count > 1 ? $width / ($count - 1) : 0.0;
        $points = [];

        foreach (array_values($values) as $i => $value) {
            $points[] = [
                'x' => round($i * $step, 2),
                'y' => round($top + (1 - $value / $max) * ($height - $top - $bottom), 2),
                'v' => $value,
            ];
        }

        if ($points === []) {
            return ['line' => '', 'area' => '', 'points' => [], 'max' => $max];
        }

        $line = 'M'.implode(' L', array_map(fn (array $p): string => $p['x'].' '.$p['y'], $points));
        $base = $height - $bottom;
        $area = $line.' L'.end($points)['x'].' '.$base.' L'.$points[0]['x'].' '.$base.' Z';

        return ['line' => $line, 'area' => $area, 'points' => $points, 'max' => $max];
    }

    /**
     * Stacked bars: one entry per bucket, each with the height of every series.
     *
     * @param  list<list<int|float>>  $series  series[s][bucket]
     * @return array{bars: list<list<array{x: float, y: float, w: float, h: float}>>, max: int|float}
     */
    public static function bars(array $series, float $width = 600, float $height = 200, float $top = 14, float $bottom = 10, float $gap = 0.35): array
    {
        $buckets = $series === [] ? 0 : count($series[0]);
        $totals = [];

        for ($i = 0; $i < $buckets; $i++) {
            $totals[$i] = array_sum(array_map(fn (array $s) => $s[$i] ?? 0, $series));
        }

        $max = max(1, $totals === [] ? 1 : max($totals));
        $slot = $buckets > 0 ? $width / $buckets : 0.0;
        $barWidth = $slot * (1 - $gap);
        $usable = $height - $top - $bottom;
        $bars = [];

        for ($i = 0; $i < $buckets; $i++) {
            $stack = [];
            $y = $height - $bottom;

            foreach ($series as $s) {
                $h = round((($s[$i] ?? 0) / $max) * $usable, 2);
                $y -= $h;
                $stack[] = [
                    'x' => round($i * $slot + ($slot - $barWidth) / 2, 2),
                    'y' => round($y, 2),
                    'w' => round($barWidth, 2),
                    'h' => $h,
                ];
            }

            $bars[] = $stack;
        }

        return ['bars' => $bars, 'max' => $max];
    }

    /**
     * Donut as stroked circle segments (stroke-dasharray technique).
     *
     * @param  array<string, int|float>  $values
     * @return list<array{key: string, value: int|float, share: float, dash: float, gap: float, offset: float}>
     */
    public static function donut(array $values, float $radius = 60): array
    {
        $total = array_sum($values);
        $circumference = 2 * M_PI * $radius;
        $segments = [];
        $cumulative = 0.0;

        foreach ($values as $key => $value) {
            if ($value <= 0 || $total <= 0) {
                continue;
            }

            $share = $value / $total;
            $dash = round($circumference * $share, 3);
            $segments[] = [
                'key' => (string) $key,
                'value' => $value,
                'share' => round($share * 100, 1),
                'dash' => $dash,
                'gap' => round($circumference - $dash, 3),
                'offset' => round(-$cumulative, 3),
            ];
            $cumulative += $circumference * $share;
        }

        return $segments;
    }
}
