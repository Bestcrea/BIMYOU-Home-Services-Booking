<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language of the current request.
 *
 * API (the Flutter apps): the Accept-Language header (ar, fr, en), English when
 * the header is missing or names no supported language.
 *
 * Web (public site): ?lang=, then the bimyon_locale cookie (the visitor's own
 * choice), then the browser's Accept-Language (ar, fr or en) and finally the
 * configured default (Arabic). The admin panel (including its Livewire
 * requests) has its own language: the bimyou_admin_locale cookie set by the
 * language menu, else the configured back-office default (French).
 */
class SetLocale
{
    public const COOKIE = 'bimyon_locale';

    public const ADMIN_COOKIE = 'bimyou_admin_locale';

    private const API_FALLBACK = 'en';

    public function handle(Request $request, Closure $next): Response
    {
        $isApi = $request->is('api/*');

        $locale = match (true) {
            $isApi => $this->fromAcceptLanguage($request) ?? self::API_FALLBACK,
            $this->isAdmin($request) => $this->normalize($request->cookie(self::ADMIN_COOKIE)) ?? $this->adminDefault(),
            default => $this->fromQuery($request)
                ?? $this->fromCookie($request)
                ?? $this->fromAcceptLanguage($request)
                ?? $this->defaultLocale(),
        };

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);

        if ($isApi) {
            $response->headers->set('Content-Language', $locale);
        }

        return $response;
    }

    /**
     * @return list<string>
     */
    private function supported(): array
    {
        return array_values(array_filter(
            (array) config('bimyou.locales', ['ar', 'fr', 'en']),
            'is_string',
        ));
    }

    private function defaultLocale(): string
    {
        $default = (string) config('bimyou.default_locale', 'ar');

        return in_array($default, $this->supported(), true) ? $default : 'ar';
    }

    private function adminDefault(): string
    {
        $default = (string) config('bimyou.admin_locale', 'fr');

        return in_array($default, $this->supported(), true) ? $default : 'fr';
    }

    private function normalize(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $primary = Str::lower((string) preg_split('/[-_]/', trim($value))[0]);

        return in_array($primary, $this->supported(), true) ? $primary : null;
    }

    private function fromQuery(Request $request): ?string
    {
        return $this->normalize($request->query('lang'));
    }

    private function fromCookie(Request $request): ?string
    {
        return $this->normalize($request->cookie(self::COOKIE));
    }

    private function fromAcceptLanguage(Request $request): ?string
    {
        // getLanguages() is already ordered by the client's quality values.
        foreach ($request->getLanguages() as $language) {
            $locale = $this->normalize($language);

            if ($locale !== null) {
                return $locale;
            }
        }

        return null;
    }

    private function isAdmin(Request $request): bool
    {
        if ($request->is('admin', 'admin/*')) {
            return true;
        }

        // Livewire posts component updates to a generic endpoint; the page that
        // sent them is identified by the Referer.
        if ($request->headers->has('X-Livewire') || $request->is('livewire*')) {
            $path = parse_url((string) $request->headers->get('referer'), PHP_URL_PATH);

            return is_string($path) && ($path === '/admin' || str_starts_with($path, '/admin/'));
        }

        return false;
    }
}
