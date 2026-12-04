<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PriceType;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Review;
use App\Models\ServiceCategory;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Models\User;
use App\Support\PublicSite;
use Database\Seeders\RoleSeeder;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Public content pages: professional profiles, service search/sort, FAQ,
 * SEO tags, sitemap and robots.txt.
 */
class PublicContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);

        config(['bimyou.currency' => 'EUR']);

        // The public site defaults to Arabic; these tests assert the English copy unless stated.
        $this->withUnencryptedCookie('bimyon_locale', 'en');
    }

    // ---------------------------------------------------------------------
    // Professional profile
    // ---------------------------------------------------------------------

    public function test_approved_professional_profile_is_public(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);
        $pro = $this->makePro('Karim Idrissi', $category, ['bio' => 'Twenty years fixing leaks in old buildings.']);
        $this->addReviews($pro, 2, ['rating' => 5]);

        $this->get(route('professionals.show', $pro->id))
            ->assertOk()
            ->assertSee('Karim Idrissi')
            ->assertSee('Twenty years fixing leaks in old buildings.')
            ->assertSee('Plumbers')
            ->assertSee('€49.50')
            ->assertSee('Verified')
            ->assertSee('Book in the BIMYON app')
            ->assertSee(route('register.client'), false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:type" content="profile"', false);
    }

    public function test_professional_profile_hides_store_buttons_until_configured(): void
    {
        $pro = $this->makePro('Karim Idrissi');

        config(['bimyou.app_store_url' => null, 'bimyou.play_store_url' => null]);
        $this->get(route('professionals.show', $pro->id))
            ->assertOk()
            ->assertDontSee('Google Play')
            ->assertDontSee('App Store');

        config([
            'bimyou.app_store_url' => 'https://apps.apple.com/app/id000000',
            'bimyou.play_store_url' => 'javascript:alert(1)',
        ]);
        $this->get(route('professionals.show', $pro->id))
            ->assertOk()
            ->assertSee('https://apps.apple.com/app/id000000', false)
            ->assertSee('App Store')
            ->assertDontSee('Google Play')
            ->assertDontSee('javascript:alert(1)', false);
    }

    public function test_unapproved_inactive_or_non_professional_accounts_are_not_found(): void
    {
        $pending = $this->makePro('Pending Pro', approved: false);
        $rejected = $this->makePro('Rejected Pro', profile: ['verification_status' => VerificationStatus::Rejected], approved: false);
        $suspended = $this->makePro('Suspended Pro', user: ['status' => UserStatus::Suspended]);
        $client = User::factory()->client()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$pending, $rejected, $suspended, $client, $admin] as $account) {
            $this->get(route('professionals.show', $account->id))->assertNotFound();
        }

        $this->get('/professionals/999999')->assertNotFound();
        $this->get('/professionals/not-a-number')->assertNotFound();
    }

    public function test_professional_profile_does_not_leak_private_data(): void
    {
        $category = ServiceCategory::factory()->create();
        $pro = $this->makePro(
            'Karim Idrissi',
            $category,
            [
                'lat' => 48.1234567,
                'lng' => 2.6543210,
                'payout_details_json' => ['iban' => 'FR7612345678901234567890123', 'account_holder' => 'Karim Idrissi'],
            ],
            ['email' => 'karim.secret@example.test', 'phone' => '+33699887766'],
        );

        $client = User::factory()->client()->create([
            'name' => 'Amina Benali',
            'email' => 'amina.secret@example.test',
            'phone' => '+33611223344',
        ]);
        Review::factory()->create([
            'tradesperson_id' => $pro->id,
            'client_id' => $client->id,
            'rating' => 4,
            'comment' => 'Arrived on time and cleaned up.',
        ]);

        $response = $this->get(route('professionals.show', $pro->id))
            ->assertOk()
            ->assertSee('Amina B.')
            ->assertSee('Arrived on time and cleaned up.');

        foreach ([
            'karim.secret@example.test',
            '+33699887766',
            '33699887766',
            'amina.secret@example.test',
            '+33611223344',
            'Benali',
            'FR7612345678901234567890123',
            'account_holder',
            '48.1234567',
            '2.6543210',
        ] as $secret) {
            $response->assertDontSee($secret, false);
        }
    }

    public function test_professional_reviews_are_paginated_ten_per_page(): void
    {
        $pro = $this->makePro('Karim Idrissi');
        $client = User::factory()->client()->create();

        // review-token-12 is the newest, review-token-01 the oldest.
        foreach (range(1, 12) as $i) {
            Review::factory()->create([
                'tradesperson_id' => $pro->id,
                'client_id' => $client->id,
                'comment' => sprintf('review-token-%02d', $i),
                'created_at' => now()->subHours(100 - $i),
            ]);
        }

        $this->get(route('professionals.show', $pro->id))
            ->assertOk()
            ->assertSee('review-token-12')
            ->assertSee('review-token-03')
            ->assertDontSee('review-token-02')
            ->assertDontSee('review-token-01')
            ->assertSee('Page 1 of 2');

        $this->get(route('professionals.show', ['user' => $pro->id, 'page' => 2]))
            ->assertOk()
            ->assertSee('review-token-02')
            ->assertSee('review-token-01')
            ->assertDontSee('review-token-12')
            ->assertSee('Page 2 of 2');

        $this->get(route('professionals.show', ['user' => $pro->id, 'page' => 9]))
            ->assertRedirect(route('professionals.show', ['user' => $pro->id, 'page' => 2]));
    }

    public function test_professional_without_reviews_shows_an_empty_state(): void
    {
        $pro = $this->makePro('Karim Idrissi');

        $this->get(route('professionals.show', $pro->id))
            ->assertOk()
            ->assertSee('No reviews yet.');
    }

    // ---------------------------------------------------------------------
    // Services: search, sort, pagination
    // ---------------------------------------------------------------------

    public function test_category_page_links_to_professional_profiles_and_hides_non_public_ones(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);
        $other = ServiceCategory::factory()->create(['name' => 'Painters', 'slug' => 'painters']);

        $visible = $this->makePro('Visible Pro', $category);
        $this->makePro('Pending Pro', $category, approved: false);
        $this->makePro('Suspended Pro', $category, user: ['status' => UserStatus::Suspended]);
        $this->makePro('Painter Pro', $other);

        // A pro whose only service in this category is switched off is not listed either.
        $inactive = $this->makePro('Inactive Service Pro');
        TradespersonService::factory()->inactive()->for($inactive->tradespersonProfile, 'tradesperson')->create([
            'category_id' => $category->id,
        ]);

        $this->get(route('services.show', 'plumbers'))
            ->assertOk()
            ->assertSee('Visible Pro')
            ->assertSee(route('professionals.show', $visible->id), false)
            ->assertDontSee('Pending Pro')
            ->assertDontSee('Suspended Pro')
            ->assertDontSee('Painter Pro')
            ->assertDontSee('Inactive Service Pro');

        $this->get(route('services.show', 'unknown-category'))->assertNotFound();
    }

    public function test_category_page_sorts_professionals_and_ignores_invalid_sort_values(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);

        $cherif = $this->makePro('Cherif Pro', $category, ['rating_avg' => 4.90]);
        $adam = $this->makePro('Adam Pro', $category, ['rating_avg' => 3.00]);
        $bilal = $this->makePro('Bilal Pro', $category, ['rating_avg' => 4.00]);
        $this->addReviews($cherif, 1);
        $this->addReviews($adam, 3);
        $this->addReviews($bilal, 5);

        // Default: best rated first.
        $this->get(route('services.show', 'plumbers'))
            ->assertOk()
            ->assertSeeInOrder(['Cherif Pro', 'Bilal Pro', 'Adam Pro']);

        $this->get(route('services.show', ['slug' => 'plumbers', 'sort' => 'rating']))
            ->assertOk()
            ->assertSeeInOrder(['Cherif Pro', 'Bilal Pro', 'Adam Pro']);

        $this->get(route('services.show', ['slug' => 'plumbers', 'sort' => 'reviews']))
            ->assertOk()
            ->assertSeeInOrder(['Bilal Pro', 'Adam Pro', 'Cherif Pro']);

        $this->get(route('services.show', ['slug' => 'plumbers', 'sort' => 'name']))
            ->assertOk()
            ->assertSeeInOrder(['Adam Pro', 'Bilal Pro', 'Cherif Pro']);

        // Anything outside the whitelist is ignored (no error, default order).
        $invalid = [
            'sort=price',
            'sort='.rawurlencode('name;DROP TABLE users'),
            'sort[]=name',
            'sort=',
            'page=abc',
        ];

        foreach ($invalid as $query) {
            $this->get('/services/plumbers?'.$query)
                ->assertOk()
                ->assertSeeInOrder(['Cherif Pro', 'Bilal Pro', 'Adam Pro']);
        }
    }

    public function test_category_page_paginates_and_keeps_the_query_string(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);

        foreach (range(1, 13) as $i) {
            $this->makePro(sprintf('Pro Number %02d', $i), $category);
        }

        $this->get(route('services.show', ['slug' => 'plumbers', 'sort' => 'name']))
            ->assertOk()
            ->assertSee('Pro Number 01')
            ->assertSee('Pro Number 12')
            ->assertDontSee('Pro Number 13')
            ->assertSee('Page 1 of 2')
            ->assertSee('sort=name&page=2');

        $this->get(route('services.show', ['slug' => 'plumbers', 'sort' => 'name', 'page' => 2]))
            ->assertOk()
            ->assertSee('Pro Number 13')
            ->assertDontSee('Pro Number 01');
    }

    public function test_category_page_includes_professionals_of_its_specialisms(): void
    {
        $parent = ServiceCategory::factory()->create(['name' => 'Engineers', 'slug' => 'engineers']);
        $child = ServiceCategory::factory()->create(['name' => 'Structural', 'slug' => 'structural', 'parent_id' => $parent->id]);
        $this->makePro('Structural Pro', $child);

        $this->get(route('services.show', 'engineers'))->assertOk()->assertSee('Structural Pro');
        $this->get(route('services.show', 'structural'))->assertOk()->assertSee('Structural Pro');
    }

    public function test_category_page_empty_state(): void
    {
        ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);

        $this->get(route('services.show', 'plumbers'))
            ->assertOk()
            ->assertSee('No approved professionals in this category yet.');
    }

    public function test_services_index_search_filters_categories_and_escapes_wildcards(): void
    {
        ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);
        $electricians = ServiceCategory::factory()->create(['name' => 'Electricians', 'slug' => 'electricians']);
        ServiceCategory::factory()->create(['name' => 'Wiring', 'slug' => 'wiring', 'parent_id' => $electricians->id]);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('Plumbers')
            ->assertSee('Electricians');

        $this->get(route('services.index', ['q' => 'plumb']))
            ->assertOk()
            ->assertSee('Plumbers')
            ->assertDontSee('Electricians')
            ->assertSee('noindex', false);

        // Matches through the name of a specialism.
        $this->get(route('services.index', ['q' => 'wir']))
            ->assertOk()
            ->assertSee('Electricians')
            ->assertDontSee('Plumbers');

        // LIKE wildcards typed by the visitor are literal characters.
        foreach (['%', '_', '%25', 'p%s'] as $term) {
            $this->get(route('services.index', ['q' => $term]))
                ->assertOk()
                ->assertSee('No categories match your search.')
                ->assertDontSee('Electricians');
        }

        // Non-string or oversized input does not break the page.
        $this->get('/services?q[]=plumb')->assertOk()->assertSee('Electricians');
        $this->get('/services?q='.str_repeat('a', 500))->assertOk()->assertSee('No categories match your search.');
    }

    // ---------------------------------------------------------------------
    // FAQ
    // ---------------------------------------------------------------------

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function faqLocales(): array
    {
        return [
            'english' => ['en', 'ltr', 'Frequently asked questions', 'What is BIMYON?'],
            'french' => ['fr', 'ltr', 'Questions fréquentes', "Qu'est-ce que BIMYON ?"],
            'arabic' => ['ar', 'rtl', 'الأسئلة الشائعة', 'ما هي BIMYON؟'],
        ];
    }

    #[DataProvider('faqLocales')]
    public function test_faq_renders_in_each_language_with_json_ld(string $locale, string $dir, string $heading, string $question): void
    {
        $response = $this->withUnencryptedCookie('bimyon_locale', $locale)
            ->get(route('faq'))
            ->assertOk()
            ->assertSee('lang="'.$locale.'"', false)
            ->assertSee('dir="'.$dir.'"', false)
            ->assertSee($heading)
            ->assertSee($question)
            ->assertSee('<details', false)
            ->assertSee('<summary', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('FAQPage', false);

        $html = $response->getContent();
        $this->assertIsString($html);

        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches));
        $data = json_decode($matches[1], true);

        $this->assertIsArray($data);
        $this->assertSame('FAQPage', $data['@type']);
        $this->assertSame(substr_count($html, '<details class="card group">'), count($data['mainEntity']));
        $this->assertGreaterThanOrEqual(40, count($data['mainEntity']));
        $this->assertSame('Question', $data['mainEntity'][0]['@type']);
        $this->assertSame('Answer', $data['mainEntity'][0]['acceptedAnswer']['@type']);
        $this->assertNotSame('', $data['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function test_faq_uses_the_configured_platform_fee_and_makes_no_unbacked_claims(): void
    {
        config(['bimyou.platform_fee_pct' => 12]);

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('platform fee of 12%')
            ->assertDontSee('guarantee')
            ->assertDontSee('insured')
            ->assertDontSee('refund within');
    }

    // ---------------------------------------------------------------------
    // SEO tags and layout
    // ---------------------------------------------------------------------

    public function test_home_has_seo_and_sharing_tags(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="theme-color" content="#021F94">', false)
            ->assertSee('<meta name="description" content="', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:site_name" content="BIMYON"', false)
            ->assertSee('property="og:locale" content="en_US"', false)
            ->assertSee('property="og:image" content="'.asset('images/og-logo.png').'"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('Skip to content');

        $this->withUnencryptedCookie('bimyon_locale', 'ar')->get('/')->assertSee('property="og:locale" content="ar_AR"', false);
        $this->withUnencryptedCookie('bimyon_locale', 'fr')->get('/')->assertSee('property="og:locale" content="fr_FR"', false);
    }

    public function test_public_pages_have_unique_titles_and_meta_descriptions(): void
    {
        $titles = [];
        $descriptions = [];

        foreach (['/', '/services', '/how-it-works', '/pricing', '/about', '/become-a-pro', '/contact', '/faq'] as $path) {
            $html = (string) $this->get($path)->assertOk()->getContent();

            $this->assertSame(1, preg_match('#<title>(.*?)</title>#s', $html, $title), $path.' has no title');
            $this->assertSame(1, preg_match('#<meta name="description" content="([^"]+)">#', $html, $description), $path.' has no meta description');

            $titles[$path] = $title[1];
            $descriptions[$path] = $description[1];
        }

        $this->assertCount(count($titles), array_unique($titles), 'Duplicate <title> across public pages');
        $this->assertCount(count($descriptions), array_unique($descriptions), 'Duplicate meta description across public pages');
    }

    public function test_layout_links_to_faq_and_marks_the_current_page(): void
    {
        $this->get('/')->assertOk()->assertSee(route('faq'), false);

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('aria-current="page"', false);
    }

    public function test_signed_in_header_links_to_the_account_page_when_it_exists(): void
    {
        if (! Route::has('account')) {
            $this->markTestSkipped('The account route is not registered.');
        }

        $client = User::factory()->client()->create();

        $this->actingAs($client)
            ->get('/')
            ->assertOk()
            ->assertSee(route('account'), false);
    }

    public function test_footer_legal_links_follow_the_published_pages(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertSame(PublicSite::legalExists('privacy'), str_contains($html, 'href="'.route('privacy').'"'));
        $this->assertSame(PublicSite::legalExists('terms'), str_contains($html, 'href="'.route('terms').'"'));
    }

    // ---------------------------------------------------------------------
    // Sitemap and robots.txt
    // ---------------------------------------------------------------------

    public function test_sitemap_lists_public_pages_categories_and_approved_professionals(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);
        $approved = $this->makePro('Approved Pro', $category);
        $pending = $this->makePro('Pending Pro', $category, approved: false);
        $suspended = $this->makePro('Suspended Pro', $category, user: ['status' => UserStatus::Suspended]);
        $client = User::factory()->client()->create();

        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $xml = (string) $response->getContent();

        $dom = new DOMDocument;
        $this->assertTrue($dom->loadXML($xml), 'Sitemap is not well-formed XML');
        $this->assertSame('urlset', $dom->documentElement?->nodeName);

        foreach (['home', 'services.index', 'how-it-works', 'pricing', 'about', 'contact', 'faq', 'become-a-pro'] as $name) {
            $this->assertStringContainsString('<loc>'.route($name).'</loc>', $xml, $name.' missing from the sitemap');
        }

        $this->assertStringContainsString('<loc>'.route('services.show', 'plumbers').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.route('professionals.show', $approved->id).'</loc>', $xml);
        $this->assertStringNotContainsString('<loc>'.route('professionals.show', $pending->id).'</loc>', $xml);
        $this->assertStringNotContainsString('<loc>'.route('professionals.show', $suspended->id).'</loc>', $xml);
        $this->assertStringNotContainsString('<loc>'.route('professionals.show', $client->id).'</loc>', $xml);
        $this->assertStringContainsString('<lastmod>', $xml);

        // Legal pages are listed only when they have been published.
        foreach (['privacy', 'terms'] as $page) {
            $this->assertSame(PublicSite::legalExists($page), str_contains($xml, '<loc>'.route($page).'</loc>'));
        }
    }

    public function test_sitemap_is_cached(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);
        $first = $this->makePro('First Pro', $category);

        $this->get('/sitemap.xml')->assertOk()->assertSee(route('professionals.show', $first->id), false);

        $second = $this->makePro('Second Pro', $category);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.route('professionals.show', $first->id).'</loc>', false)
            ->assertDontSee('<loc>'.route('professionals.show', $second->id).'</loc>', false);
    }

    public function test_robots_txt_allows_crawling_only_in_production(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'), 'A static public/robots.txt would bypass the route.');

        config(['app.env' => 'production']);
        $production = $this->get('/robots.txt')->assertOk();
        $this->assertStringContainsString('text/plain', (string) $production->headers->get('Content-Type'));
        $production
            ->assertSee('User-agent: *')
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /dashboard')
            ->assertSee('Disallow: /account')
            ->assertSee('Disallow: /login')
            ->assertSee('Disallow: /register')
            ->assertSee('Disallow: /verify-otp')
            ->assertSee('Disallow: /lang/')
            ->assertSee('Disallow: /api')
            ->assertSee('Allow: /')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));
        $this->assertStringNotContainsString("Disallow: /\n", (string) $production->getContent());

        config(['app.env' => 'staging']);
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('/robots.txt')->assertOk()->getContent());

        config(['app.env' => 'local']);
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('/robots.txt')->assertOk()->getContent());
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $profile  profile attributes
     * @param  array<string, mixed>  $user  account attributes
     */
    private function makePro(
        string $name,
        ?ServiceCategory $category = null,
        array $profile = [],
        array $user = [],
        bool $approved = true,
    ): User {
        $account = User::factory()->tradesperson()->create(array_merge(['name' => $name], $user));

        $factory = TradespersonProfile::factory();

        if ($approved) {
            $factory = $factory->approved();
        }

        $tradesperson = $factory->for($account)->create($profile);

        if ($category !== null) {
            TradespersonService::factory()->for($tradesperson, 'tradesperson')->create([
                'category_id' => $category->id,
                'price_type' => PriceType::Hourly,
                'base_price' => 4500,
            ]);
        }

        return $account->load('tradespersonProfile');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function addReviews(User $pro, int $count, array $overrides = []): void
    {
        $client = User::factory()->client()->create();

        Review::factory()->count($count)->create(array_merge([
            'tradesperson_id' => $pro->id,
            'client_id' => $client->id,
        ], $overrides));
    }
}
