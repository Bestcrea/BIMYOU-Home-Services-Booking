<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The marketing / information pages (how it works, become a pro, about, contact).
 */
class InfoPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return [
            'how it works' => ['/how-it-works'],
            'become a pro' => ['/become-a-pro'],
            'about' => ['/about'],
            'contact' => ['/contact'],
        ];
    }

    #[DataProvider('pages')]
    public function test_pages_render_in_every_language(string $path): void
    {
        foreach (['ar', 'fr', 'en'] as $locale) {
            $this->get($path.'?lang='.$locale)
                ->assertOk()
                ->assertSee('data-reveal', false)
                ->assertSee('<h1', false);
        }
    }

    public function test_contact_page_shows_the_contact_details_and_the_map(): void
    {
        $this->get('/contact?lang=fr')
            ->assertOk()
            ->assertSee('mailto:contact@bimyou.ma', false)
            ->assertSee('tel:+212719199465', false)
            ->assertSee('https://wa.me/212719199465', false)
            ->assertSee('+212 719-199465')
            ->assertSee('Casablanca, Maroc')
            ->assertSee('openstreetmap.org/export/embed.html', false);
    }

    public function test_contact_details_can_be_changed_from_the_configuration(): void
    {
        config([
            'bimyou.support_email' => 'help@example.test',
            'bimyou.support_phone' => '+212 600-000000',
            'bimyou.support_whatsapp' => '212600000000',
        ]);

        $this->get('/contact?lang=en')
            ->assertOk()
            ->assertSee('mailto:help@example.test', false)
            ->assertSee('https://wa.me/212600000000', false)
            ->assertDontSee('contact@bimyou.ma');
    }

    public function test_become_a_pro_links_to_the_tradesperson_registration(): void
    {
        $this->get('/become-a-pro?lang=en')
            ->assertOk()
            ->assertSee(route('register.tradesperson'), false);
    }

    public function test_how_it_works_lists_the_four_steps(): void
    {
        $this->get('/how-it-works?lang=en')
            ->assertOk()
            ->assertSeeInOrder(['Find a verified pro', 'Book and message', 'Pay securely', 'Leave a review']);
    }
}
