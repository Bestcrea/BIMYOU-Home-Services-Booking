<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Property;
use App\Models\TradespersonProfile;
use App\Models\User;
use App\Support\Faq;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The full FAQ page and the in-depth sections of the home page.
 */
class FaqAndHomeDepthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
        config(['bimyou.currency' => 'EUR']);
        $this->withUnencryptedCookie('bimyon_locale', 'en');
    }

    // ---------------------------------------------------------------------
    // FAQ
    // ---------------------------------------------------------------------

    public function test_the_faq_has_at_least_thirty_questions_in_several_groups(): void
    {
        $groups = Faq::groups();
        $total = collect($groups)->sum(fn (array $group): int => count($group['items']));

        $this->assertGreaterThanOrEqual(30, $total);
        $this->assertGreaterThanOrEqual(6, count($groups));

        foreach ($groups as $group) {
            $this->assertNotEmpty($group['items'], 'Empty group: '.$group['id']);
        }
    }

    public function test_every_question_and_answer_is_filled_and_unique(): void
    {
        $questions = [];

        foreach (Faq::groups() as $group) {
            foreach ($group['items'] as $item) {
                $this->assertNotSame('', trim($item['q']));
                $this->assertGreaterThan(40, mb_strlen($item['a']), 'Answer too short: '.$item['q']);
                $this->assertStringEndsWith('?', $item['q'], 'A FAQ question must end with a question mark: '.$item['q']);
                // No raw translation placeholder may reach the page.
                $this->assertDoesNotMatchRegularExpression('/:[a-z]+\b/', $item['a'], 'Unreplaced placeholder in: '.$item['q']);
                $questions[] = $item['q'];
            }
        }

        $this->assertSame(count($questions), count(array_unique($questions)));
    }

    public function test_faq_page_lists_every_group_a_search_box_and_the_new_topics(): void
    {
        $response = $this->get(route('faq'))
            ->assertOk()
            ->assertSee('data-faq-search', false)
            ->assertSee('Real estate')
            ->assertDontSee('Catering and food')
            ->assertSee('Bookings and jobs')
            ->assertSee('Account and support')
            ->assertSee('Can I delete my account?')
            ->assertSee('Does BIMYON handle the sale or the rental itself?');

        foreach (Faq::groups() as $group) {
            $response->assertSee('id="faq-'.$group['id'].'"', false);
        }

        $html = (string) $response->getContent();
        $this->assertSame(
            collect(Faq::groups())->sum(fn (array $g): int => count($g['items'])),
            substr_count($html, '<details class="card group">'),
        );
    }

    public function test_faq_answers_use_the_configured_values_and_make_no_unbacked_claims(): void
    {
        config(['bimyou.platform_fee_pct' => 12, 'bimyou.properties.max_images' => 9, 'bimyou.properties.max_per_user' => 25]);

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('platform fee of 12%')
            ->assertSee('Up to 9 photos per listing and up to 25 listings per account.')
            ->assertSee('currently EUR')
            ->assertDontSee('guarantee')
            ->assertDontSee('insured')
            ->assertDontSee('refund within')
            ->assertDontSee('within 24 hours');
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function faqLocales(): array
    {
        return [
            'french' => ['fr', 'BIMYON est-il gratuit pour les clients ?', 'Is BIMYON free for clients?'],
            'arabic' => ['ar', 'هل BIMYON مجانية للعملاء؟', 'Is BIMYON free for clients?'],
        ];
    }

    #[DataProvider('faqLocales')]
    public function test_new_questions_are_translated(string $locale, string $translated, string $english): void
    {
        $this->withUnencryptedCookie('bimyon_locale', $locale)
            ->get(route('faq'))
            ->assertOk()
            ->assertSee($translated)
            ->assertDontSee($english);
    }

    // ---------------------------------------------------------------------
    // Home page sections
    // ---------------------------------------------------------------------

    public function test_home_shows_the_trust_section_the_faq_preview_and_the_professionals_section(): void
    {
        config(['bimyou.platform_fee_pct' => 12]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Your safety is built in')
            ->assertSee('Verified identity')
            ->assertSee('Pay after the job')
            ->assertSee(route('faq').'#faq-payments', false)
            ->assertSee('Frequently asked questions')
            ->assertSee('How are professionals verified?')
            ->assertSee('See all '.collect(Faq::groups())->sum(fn (array $g): int => count($g['items'])).' questions')
            ->assertSee('Are you a tradesperson?')
            ->assertSee('A platform fee of 12% applies only to paid jobs.')
            ->assertSee(route('register.tradesperson'), false);
    }

    public function test_home_cities_link_to_real_estate_with_the_number_of_listings(): void
    {
        Property::factory()->count(2)->create(['city' => 'Rabat']);
        Property::factory()->pending()->create(['city' => 'Rabat']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Rabat-Salé-Kénitra')
            ->assertSee('Fès-Meknès')
            ->assertSee(route('properties.index', ['city' => 'Rabat']), false)
            ->assertSee('(2)');
    }

    public function test_home_numbers_come_from_the_database_and_hide_zero_values(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('BIMYON in numbers')
            ->assertSee('Cities covered')
            ->assertDontSee('Approved professionals')
            ->assertDontSee('Properties online');

        $this->seed(ServiceCategorySeeder::class);
        $pro = User::factory()->tradesperson()->create();
        TradespersonProfile::factory()->approved()->for($pro)->create();
        Property::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Approved professionals')
            ->assertSee('Properties online')
            ->assertSee('Service categories');
    }

    public function test_app_download_section_only_appears_when_store_links_are_configured(): void
    {
        config(['bimyou.play_store_url' => null, 'bimyou.app_store_url' => null]);
        $this->get('/')->assertOk()->assertDontSee('Get the BIMYON app');

        config(['bimyou.play_store_url' => 'https://play.google.com/store/apps/details?id=ma.bimyon']);
        $this->get('/')->assertOk()->assertSee('Get the BIMYON app')->assertSee('Google Play')->assertDontSee('App Store');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function homeLocales(): array
    {
        return [
            'french' => ['fr', 'Votre sécurité est intégrée'],
            'arabic' => ['ar', 'أمانك مدمج في كل خطوة'],
        ];
    }

    #[DataProvider('homeLocales')]
    public function test_new_home_sections_are_translated(string $locale, string $heading): void
    {
        $this->withUnencryptedCookie('bimyon_locale', $locale)
            ->get('/')
            ->assertOk()
            ->assertSee($heading)
            ->assertDontSee('Your safety is built in');
    }
}
