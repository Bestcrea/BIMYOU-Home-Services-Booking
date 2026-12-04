<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\LegalPage;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bimyon-legal-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->directory, 0777, true);

        config(['bimyou.legal_path' => $this->directory]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_nothing_is_published_without_files(): void
    {
        $this->assertFalse(LegalPage::exists('privacy'));
        $this->assertFalse(LegalPage::exists('terms'));
        $this->assertNull(LegalPage::path('privacy', 'ar'));

        $this->get('/privacy')->assertNotFound();
        $this->get('/terms')->assertNotFound();
    }

    public function test_unknown_pages_never_resolve(): void
    {
        $this->writeFile('secret.html', 'x');
        $this->writeFile('privacy.html', 'x');

        $this->assertFalse(LegalPage::exists('secret'));
        $this->assertNull(LegalPage::path('../privacy', 'en'));
        $this->assertNull(LegalPage::resolve('secret'));
    }

    public function test_language_file_wins_over_the_neutral_file(): void
    {
        $this->writeFile('privacy.html', '<p>NEUTRAL</p>');
        $this->writeFile('privacy.ar.html', '<p>ARABIC</p>');
        $this->writeFile('privacy.fr.html', '<p>FRENCH</p>');

        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'privacy.ar.html', LegalPage::path('privacy', 'ar'));
        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'privacy.fr.html', LegalPage::path('privacy', 'fr'));
        // No English file: the neutral one is next.
        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'privacy.html', LegalPage::path('privacy', 'en'));
        $this->assertSame(
            ['path' => $this->directory.DIRECTORY_SEPARATOR.'privacy.html', 'locale' => null],
            LegalPage::resolve('privacy', 'en'),
        );
    }

    public function test_locale_codes_are_normalised(): void
    {
        $this->writeFile('terms.fr.html', '<p>FRENCH</p>');

        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'terms.fr.html', LegalPage::path('terms', 'fr-FR'));
        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'terms.fr.html', LegalPage::path('terms', 'FR_ma'));
    }

    public function test_a_page_counts_as_published_when_any_language_file_exists(): void
    {
        $this->writeFile('privacy.fr.html', '<p>FRENCH</p>');

        $this->assertTrue(LegalPage::exists('privacy'));
        $this->assertFalse(LegalPage::exists('terms'));

        // Visitors in another language get the file that exists.
        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'privacy.fr.html', LegalPage::path('privacy', 'ar'));
        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'privacy.fr.html', LegalPage::path('privacy', 'en'));
        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'privacy.fr.html', LegalPage::path('privacy', null));
    }

    public function test_default_language_is_preferred_among_the_fallbacks(): void
    {
        config(['bimyou.default_locale' => 'ar']);
        $this->writeFile('privacy.en.html', '<p>ENGLISH</p>');
        $this->writeFile('privacy.ar.html', '<p>ARABIC</p>');

        $this->assertSame($this->directory.DIRECTORY_SEPARATOR.'privacy.ar.html', LegalPage::path('privacy', 'fr'));
    }

    public function test_route_serves_the_visitors_language(): void
    {
        $this->writeFile('privacy.html', '<p>NEUTRAL-TEXT</p>');
        $this->writeFile('privacy.ar.html', '<p>ARABIC-TEXT</p>');

        $this->withUnencryptedCookie('bimyon_locale', 'ar')
            ->get('/privacy')
            ->assertOk()
            ->assertSee('ARABIC-TEXT', false)
            ->assertDontSee('NEUTRAL-TEXT', false)
            ->assertDontSee('<div lang=', false);

        $this->withUnencryptedCookie('bimyon_locale', 'fr')
            ->get('/privacy')
            ->assertOk()
            ->assertSee('NEUTRAL-TEXT', false)
            ->assertDontSee('ARABIC-TEXT', false);
    }

    public function test_text_in_another_language_is_marked_up_as_such(): void
    {
        $this->writeFile('terms.fr.html', '<p>CONDITIONS</p>');

        $this->withUnencryptedCookie('bimyon_locale', 'en')
            ->get('/terms')
            ->assertOk()
            ->assertSee('CONDITIONS', false)
            ->assertSee('<div lang="fr" dir="ltr"', false);
    }

    public function test_route_is_404_for_a_page_without_files(): void
    {
        $this->writeFile('privacy.en.html', '<p>ENGLISH</p>');

        $this->withUnencryptedCookie('bimyon_locale', 'en')->get('/privacy')->assertOk();
        $this->withUnencryptedCookie('bimyon_locale', 'en')->get('/terms')->assertNotFound();
    }

    private function writeFile(string $file, string $contents): void
    {
        File::put($this->directory.DIRECTORY_SEPARATOR.$file, $contents);
    }
}
