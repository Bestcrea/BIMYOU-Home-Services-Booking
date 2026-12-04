<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Picks the animated illustration of a service category from its slug, by
 * keyword (same rules as the mobile app's `tradeKindFor`), so a trade has the
 * same look on the website and in the app.
 */
final class TradeArt
{
    /** Illustrations, in the order the home page slider shows them. */
    public const SLIDER_ORDER = [
        'painting',
        'carpentry',
        'ironwork',
        'aluminium',
        'plumbing',
        'electricity',
        'cleaning',
        'plastering',
        'construction',
        'realestate',
    ];

    public static function kindFor(string $slug): string
    {
        $s = strtolower($slug);
        $has = static function (array $keywords) use ($s): bool {
            foreach ($keywords as $keyword) {
                if (str_contains($s, $keyword)) {
                    return true;
                }
            }

            return false;
        };

        return match (true) {
            $has(['land-houses', 'real-estate', 'immobilier', 'property']) => 'realestate',
            $has(['paint', 'peintur', 'decorat']) => 'painting',
            $has(['carpen', 'joiner', 'wood', 'menuis']) => 'carpentry',
            $has(['weld', 'metalwork', 'soud', 'ferron', 'lock', 'serrur']) => 'ironwork',
            $has(['alumin', 'glass', 'vitr']) => 'aluminium',
            $has(['plumb', 'plomb', 'waterproof', 'pool', 'piscine']) => 'plumbing',
            $has(['electric', 'solar', 'solaire', 'surveill', 'secur']) => 'electricity',
            $has(['clean', 'nettoy', 'menage', 'pest']) => 'cleaning',
            $has(['plaster', 'platr', 'ceiling', 'tile', 'carrel', 'floor']) => 'plastering',
            $has(['construct', 'mason', 'macon', 'build', 'structural', 'engineer', 'ingenieur', 'architect', 'survey', 'roof', 'toit']) => 'construction',
            default => 'generic',
        };
    }

    /**
     * One category per illustration, in slider order (the first category that
     * maps to each illustration wins).
     *
     * @param  iterable<\App\Models\ServiceCategory>  $categories
     * @return list<array{kind: string, category: \App\Models\ServiceCategory}>
     */
    public static function slides(iterable $categories): array
    {
        $byKind = [];
        foreach ($categories as $category) {
            $kind = self::kindFor((string) $category->slug);
            if ($kind !== 'generic' && ! isset($byKind[$kind])) {
                $byKind[$kind] = $category;
            }
        }

        $slides = [];
        foreach (self::SLIDER_ORDER as $kind) {
            if (isset($byKind[$kind])) {
                $slides[] = ['kind' => $kind, 'category' => $byKind[$kind]];
            }
        }

        return $slides;
    }
}
