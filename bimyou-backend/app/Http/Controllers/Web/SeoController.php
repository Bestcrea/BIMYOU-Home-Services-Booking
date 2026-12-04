<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\ServiceCategory;
use App\Support\PublicSite;
use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * robots.txt and sitemap.xml (served by routes, so public/robots.txt must not exist).
 */
class SeoController extends Controller
{
    private const SITEMAP_TTL_SECONDS = 3600;

    /** The sitemap protocol allows 50,000 URLs per file; keep a margin for static pages and categories. */
    private const MAX_PROFESSIONALS = 40000;

    private const MAX_PROPERTIES = 5000;

    public function robots(): Response
    {
        // Only the production site is indexable. Staging and local copies must never be crawled.
        if (config('app.env') !== 'production') {
            $lines = ['User-agent: *', 'Disallow: /'];
        } else {
            $lines = [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /dashboard',
                'Disallow: /account',
                'Disallow: /login',
                'Disallow: /register',
                'Disallow: /verify-otp',
                'Disallow: /forgot-password',
                'Disallow: /reset-password',
                'Disallow: /lang/',
                'Disallow: /api',
                'Allow: /',
                '',
                'Sitemap: '.url('/sitemap.xml'),
            ];
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember(
            'sitemap.xml:'.md5(url('/')),
            self::SITEMAP_TTL_SECONDS,
            fn (): string => $this->buildSitemap(),
        );

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function buildSitemap(): string
    {
        /** @var list<array{loc: string, lastmod: ?string}> $urls */
        $urls = [];

        $add = static function (string $loc, ?CarbonInterface $lastmod = null) use (&$urls): void {
            $urls[] = ['loc' => $loc, 'lastmod' => $lastmod?->toAtomString()];
        };

        foreach (['home', 'services.index', 'properties.index', 'how-it-works', 'pricing', 'about', 'contact', 'faq', 'become-a-pro'] as $name) {
            $add(route($name));
        }

        foreach (['privacy', 'terms'] as $page) {
            if (PublicSite::legalExists($page)) {
                $add(route($page));
            }
        }

        foreach (ServiceCategory::query()->orderBy('id')->get(['id', 'slug', 'updated_at']) as $category) {
            // Real-estate categories redirect to the property listings: they are not pages of their own.
            if ($category->isRealEstate()) {
                continue;
            }

            $add(route('services.show', $category->slug), $category->updated_at);
        }

        $profiles = PublicSite::profiles()
            ->select(['tradesperson_profiles.id', 'tradesperson_profiles.user_id', 'tradesperson_profiles.updated_at'])
            ->orderBy('tradesperson_profiles.id')
            ->limit(self::MAX_PROFESSIONALS)
            ->get();

        foreach ($profiles as $profile) {
            $add(route('professionals.show', $profile->user_id), $profile->updated_at);
        }

        $properties = Property::query()
            ->published()
            ->orderBy('id')
            ->limit(self::MAX_PROPERTIES)
            ->get(['id', 'slug', 'updated_at']);

        foreach ($properties as $property) {
            $add(route('properties.show', $property->slug), $property->updated_at);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';

            if ($url['lastmod'] !== null) {
                $xml .= '<lastmod>'.$url['lastmod'].'</lastmod>';
            }

            $xml .= "</url>\n";
        }

        return $xml.'</urlset>'."\n";
    }
}
