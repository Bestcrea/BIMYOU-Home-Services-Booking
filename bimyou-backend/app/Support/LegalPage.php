<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Finds the lawyer-approved HTML for a legal page (privacy policy, terms).
 *
 * The app ships no legal text. The owner drops fragments into resources/legal
 * (or the directory named by config('bimyou.legal_path')):
 *
 *   {page}.{locale}.html   language specific (ar, fr, en), tried first
 *   {page}.html            any language, tried second
 *
 * When neither exists for the visitor's language, any other language file is
 * used (default language first) so a page counts as published as soon as ANY of
 * its files exists. The footer and the routes must use exists() so both agree.
 */
final class LegalPage
{
    /** @var list<string> */
    public const PAGES = ['privacy', 'terms', 'delete-account'];

    /** @var list<string> */
    private const LOCALES = ['ar', 'fr', 'en'];

    /**
     * Folder that holds the HTML fragments.
     */
    public static function directory(): string
    {
        $configured = config('bimyou.legal_path');

        return is_string($configured) && $configured !== ''
            ? rtrim($configured, '/\\')
            : resource_path('legal');
    }

    /**
     * True when at least one file (any language) exists for the page.
     */
    public static function exists(string $page): bool
    {
        return self::resolve($page, null) !== null;
    }

    /**
     * Absolute path of the best file for the page and language, or null.
     */
    public static function path(string $page, ?string $locale = null): ?string
    {
        return self::resolve($page, $locale)['path'] ?? null;
    }

    /**
     * Best file for the page and language.
     *
     * `locale` is the language of the file that was picked: null for the
     * language-neutral {page}.html, otherwise ar / fr / en.
     *
     * @return array{path: string, locale: string|null}|null
     */
    public static function resolve(string $page, ?string $locale = null): ?array
    {
        if (! in_array($page, self::PAGES, true)) {
            return null;
        }

        $directory = self::directory();

        foreach (self::candidates($locale) as $candidate) {
            $file = $candidate === null ? $page.'.html' : $page.'.'.$candidate.'.html';
            $path = $directory.DIRECTORY_SEPARATOR.$file;

            if (is_file($path)) {
                return ['path' => $path, 'locale' => $candidate];
            }
        }

        return null;
    }

    /**
     * Lookup order: the visitor's language, the neutral file, the default
     * language, then the remaining languages.
     *
     * @return list<string|null>
     */
    private static function candidates(?string $locale): array
    {
        $order = [];
        $push = static function (?string $value) use (&$order): void {
            if (! in_array($value, $order, true)) {
                $order[] = $value;
            }
        };

        $preferred = self::normalize($locale);

        if ($preferred !== null) {
            $push($preferred);
        }

        $push(null);
        $push(self::normalize((string) config('bimyou.default_locale', 'ar')));

        foreach (self::LOCALES as $known) {
            $push($known);
        }

        return $order;
    }

    private static function normalize(?string $locale): ?string
    {
        if ($locale === null || $locale === '') {
            return null;
        }

        $primary = strtolower((string) preg_split('/[-_]/', trim($locale))[0]);

        return in_array($primary, self::LOCALES, true) ? $primary : null;
    }
}
