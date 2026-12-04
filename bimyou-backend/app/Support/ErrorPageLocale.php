<?php

declare(strict_types=1);

namespace App\Support;

use Throwable;

/**
 * Picks the language of the standalone error pages (500, 503 and the
 * framework fallbacks). These pages must not depend on the session, the
 * database or any middleware having run, so the language is read straight from
 * the request the same way the SetLocale middleware does for the web:
 * ?lang=, then the bimyon_locale cookie, then the browser's Accept-Language,
 * then the configured default (Arabic).
 * Admin, API and Livewire requests keep the locale the middleware chose.
 */
final class ErrorPageLocale
{
    private const SUPPORTED = ['ar', 'fr', 'en'];

    /**
     * Resolve the language and make it the application locale.
     */
    public static function apply(): string
    {
        $locale = self::resolve();

        try {
            app()->setLocale($locale);
        } catch (Throwable) {
            // Rendering an error page must never fail.
        }

        return $locale;
    }

    public static function resolve(): string
    {
        try {
            $request = request();

            if ($request->is('admin', 'admin/*', 'api/*', 'livewire*')) {
                return self::supported(app()->getLocale()) ?? 'en';
            }

            foreach ([$request->query('lang'), $request->cookie('bimyon_locale')] as $candidate) {
                $locale = self::supported($candidate);

                if ($locale !== null) {
                    return $locale;
                }
            }

            foreach ($request->getLanguages() as $language) {
                $locale = self::supported($language);

                if ($locale !== null) {
                    return $locale;
                }
            }

            return self::supported(config('bimyou.default_locale', 'ar')) ?? 'ar';
        } catch (Throwable) {
            return 'ar';
        }
    }

    private static function supported(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $primary = strtolower((string) preg_split('/[-_]/', trim($value))[0]);

        return in_array($primary, self::SUPPORTED, true) ? $primary : null;
    }
}
