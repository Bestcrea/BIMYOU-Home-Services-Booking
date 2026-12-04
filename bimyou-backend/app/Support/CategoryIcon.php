<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Line icon of a service category, picked from its slug/name by keyword
 * (one distinct icon per trade, so categories are recognisable at a glance).
 */
final class CategoryIcon
{
    /** @var array<string, string> SVG path data (24x24, stroke icons). */
    private const PATHS = [
        'plumbing' => 'M12 3s6 6.5 6 10.5a6 6 0 0 1-12 0C6 9.5 12 3 12 3Zm-2.5 11a2.5 2.5 0 0 0 2.5 2.5',
        'electricity' => 'M13 2 4 14h7l-1 8 9-12h-7l1-8Z',
        'painting' => 'M5 4h12v5H5zM17 6.5h2.5V12H12v3M10.5 15h3v6h-3z',
        'carpentry' => 'M14 4l6 6-3 3-6-6 3-3ZM11 9l-7 7 4 4 7-7M14 4l-2-2',
        'ironwork' => 'M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3M12 15v2',
        'aluminium' => 'M4 4h16v16H4zM12 4v16M4 12h16',
        'cleaning' => 'M12 3l1.8 4.7L18.5 9l-4.7 1.8L12 15.5l-1.8-4.7L5.5 9l4.7-1.3L12 3ZM18 15l.9 2.1L21 18l-2.1.9L18 21l-.9-2.1L15 18l2.1-.9L18 15Z',
        'plastering' => 'M4 20l8-8M14 4l6 6-5 2-3-3 2-5Z',
        'construction' => 'M4 16a8 8 0 0 1 16 0M3 16h18v3H3zM12 8v5',
        'engineer' => 'M3 15 15 3l6 6L9 21 3 15ZM7.5 14.5l2 2M10.5 11.5l2 2M13.5 8.5l2 2',
        'architect' => 'M4 20l1-4L16 5l3 3L8 19l-4 1ZM14 7l3 3',
        'garden' => 'M12 21v-8M12 13c0-4 3-6 7-6 0 4-2 7-7 6ZM12 15c0-3-2-5-6-5 0 3 2 5.5 6 5Z',
        'appliance' => 'M5 3h14v18H5zM5 8h14M12 17a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM8 5.5h.01M11 5.5h.01',
        'survey' => 'M12 21s7-5.5 7-11a7 7 0 0 0-14 0c0 5.5 7 11 7 11ZM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
        'realestate' => 'M3 11 12 4l9 7M5.5 10v10h13V10M10 20v-5h4v5',
        'generic' => 'M14.7 6.3a4 4 0 0 0-5.4 5.1L3.5 17.2a2 2 0 0 0 2.8 2.8l5.8-5.8a4 4 0 0 0 5.1-5.4l-2.6 2.6-2.4-.6-.6-2.4 2.6-2.6Z',
    ];

    public static function kind(string $slug, string $name = ''): string
    {
        $s = strtolower($slug.' '.$name);

        $rules = [
            'realestate' => ['land-houses', 'real-estate', 'immobilier', 'property'],
            'appliance' => ['appliance', 'electromenager', 'électroménager', 'washing', 'fridge'],
            'garden' => ['garden', 'jardin', 'landscap', 'paysag', 'lawn'],
            'survey' => ['survey', 'topograph'],
            'painting' => ['paint', 'peintur'],
            'architect' => ['architect', 'decorator', 'interior', 'décorateur'],
            'engineer' => ['engineer', 'ingenieur', 'ingénieur'],
            'carpentry' => ['carpen', 'joiner', 'wood', 'menuis', 'charpent'],
            'ironwork' => ['weld', 'metalwork', 'soud', 'ferron', 'lock', 'serrur', 'iron'],
            'aluminium' => ['alumin', 'glass', 'vitr'],
            'plumbing' => ['plumb', 'plomb', 'waterproof', 'pool', 'piscine'],
            'electricity' => ['electric', 'électric', 'solar', 'solaire', 'surveill', 'secur'],
            'cleaning' => ['clean', 'nettoy', 'menage', 'ménage', 'pest'],
            'plastering' => ['plaster', 'platr', 'plâtr', 'ceiling', 'tile', 'carrel', 'floor'],
            'construction' => ['construct', 'mason', 'maçon', 'macon', 'build', 'bâtis', 'roof', 'toit'],
        ];

        foreach ($rules as $kind => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($s, $keyword)) {
                    return $kind;
                }
            }
        }

        return 'generic';
    }

    public static function svg(string $kind, string $class = ''): string
    {
        $d = self::PATHS[$kind] ?? self::PATHS['generic'];

        return '<svg'.($class !== '' ? ' class="'.e($class).'"' : '').' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
    }

    public static function forCategory(\App\Models\ServiceCategory $category, string $class = ''): string
    {
        return self::svg(self::kind((string) $category->slug, (string) $category->name), $class);
    }
}
