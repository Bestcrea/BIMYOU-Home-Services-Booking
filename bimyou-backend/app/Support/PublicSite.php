<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\PriceType;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\TradespersonProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Helpers shared by the public pages (professional profiles, listings, sitemap, layout).
 *
 * A professional is public only when the profile is approved by the admin team
 * AND the account is an active tradesperson account.
 */
final class PublicSite
{
    /**
     * Moroccan cities shown as the coverage area (translated in the views).
     *
     * @return list<string>
     */
    public static function cities(): array
    {
        return ['Casablanca', 'Rabat', 'Marrakech', 'Tangier', 'Fes', 'Agadir', 'Meknes', 'Tetouan'];
    }

    /**
     * The administrative region of each city shown on the site.
     *
     * @return array<string, string>
     */
    public static function cityRegions(): array
    {
        return [
            'Casablanca' => 'Casablanca-Settat',
            'Rabat' => 'Rabat-Salé-Kénitra',
            'Marrakech' => 'Marrakech-Safi',
            'Tangier' => 'Tanger-Tétouan-Al Hoceïma',
            'Fes' => 'Fès-Meknès',
            'Agadir' => 'Souss-Massa',
            'Meknes' => 'Fès-Meknès',
            'Tetouan' => 'Tanger-Tétouan-Al Hoceïma',
        ];
    }

    /**
     * Profiles that may be shown on the public site. The users table is joined
     * (columns are qualified) so callers can sort by the professional's name.
     *
     * @return Builder<TradespersonProfile>
     */
    public static function profiles(): Builder
    {
        return TradespersonProfile::query()
            ->select('tradesperson_profiles.*')
            ->join('users', 'users.id', '=', 'tradesperson_profiles.user_id')
            ->where('tradesperson_profiles.verification_status', VerificationStatus::Approved->value)
            ->where('users.status', UserStatus::Active->value);
    }

    /**
     * The public profile of a user, or null when it must not be shown
     * (no professional profile, suspended/deleted, pending or rejected). The account's
     * active space does not matter: a professional who is browsing as a client stays visible.
     */
    public static function publicProfile(User $user): ?TradespersonProfile
    {
        if ($user->status !== UserStatus::Active) {
            return null;
        }

        $profile = $user->tradespersonProfile;

        if ($profile === null || $profile->verification_status !== VerificationStatus::Approved) {
            return null;
        }

        return $profile;
    }

    /**
     * Escapes a user supplied string for a LIKE pattern that uses "!" as the
     * escape character (portable: MySQL, PostgreSQL and SQLite all accept
     * `LIKE ? ESCAPE '!'`).
     */
    public static function likeContains(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }

    /**
     * ISO code of the currency amounts are charged and displayed in.
     */
    public static function currency(): string
    {
        return strtoupper((string) config('bimyou.currency', 'MAD'));
    }

    /**
     * Currency as customers read it: "DH" for the Moroccan dirham, else the ISO code.
     */
    public static function currencyLabel(): string
    {
        $code = self::currency();

        return $code === 'MAD' ? 'DH' : $code;
    }

    /**
     * "25 DH / hour", "Fixed price: €80.00" or "Quote on request" (same wording as the apps).
     * The amount is wrapped in LRI..PDI so it keeps its order inside Arabic text.
     */
    /**
     * "Fixed price: 110 DH". With $forClient the platform commission is added on
     * top of the professional's price (the amount the client really pays); the
     * professional's own pages keep showing the base price.
     */
    public static function priceLabel(PriceType $type, int $minorUnits, bool $forClient = false): string
    {
        if ($type === PriceType::Quote || $minorUnits <= 0) {
            return __('Quote on request');
        }

        if ($forClient) {
            $minorUnits = Pricing::total($minorUnits);
        }

        $price = "\u{2066}".Money::format($minorUnits, self::currency())."\u{2069}";

        return $type === PriceType::Hourly
            ? __(':price / hour', ['price' => $price])
            : __('Fixed price: :price', ['price' => $price]);
    }

    /**
     * "Amina Benali" -> "Amina B." (reviewers are shown with an abbreviated last name).
     */
    public static function shortName(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);

        if ($parts === false || $parts === []) {
            return __('Client');
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        return $parts[0].' '.mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)).'.';
    }

    public static function initial(?string $name): string
    {
        $initial = mb_strtoupper(mb_substr(trim((string) $name), 0, 1));

        return $initial !== '' ? $initial : 'B';
    }

    /**
     * Whether a legal page (privacy, terms) has been published: the
     * LegalPage helper when it exists, otherwise a resources/legal/{page}[.lang].html file.
     */
    public static function legalExists(string $page): bool
    {
        if (class_exists(LegalPage::class)) {
            return (bool) LegalPage::exists($page);
        }

        foreach (['', '.ar', '.fr', '.en'] as $suffix) {
            if (is_file(resource_path('legal/'.$page.$suffix.'.html'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * App store links (null until the owner configures them).
     *
     * @return array{app_store: ?string, play_store: ?string}
     */
    public static function storeLinks(): array
    {
        $clean = static function (mixed $value): ?string {
            $value = is_string($value) ? trim($value) : '';

            return $value !== '' && preg_match('#^https?://#i', $value) === 1 ? $value : null;
        };

        return [
            'app_store' => $clean(config('bimyou.app_store_url')),
            'play_store' => $clean(config('bimyou.play_store_url')),
        ];
    }
}
