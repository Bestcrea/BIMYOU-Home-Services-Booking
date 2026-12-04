<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The branded HTML error pages. API requests keep their JSON errors.
 * No database is migrated here on purpose: the error pages must not need it.
 */
class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Routes that fail on purpose, outside the web middleware group (no session).
        Route::get('/_test/abort/{status}', fn (int $status) => abort($status))->whereNumber('status');
    }

    public function test_404_is_translated_in_every_language(): void
    {
        $expected = [
            'ar' => 'الصفحة غير موجودة',
            'fr' => 'Page introuvable',
            'en' => 'Page not found',
        ];

        foreach ($expected as $locale => $heading) {
            $this->withUnencryptedCookie('bimyon_locale', $locale)
                ->get('/no-such-page')
                ->assertNotFound()
                ->assertSee($heading)
                ->assertSee('lang="'.$locale.'"', false)
                ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
                ->assertSee(route('home'), false);
        }
    }

    public function test_404_defaults_to_arabic_without_a_cookie(): void
    {
        $this->withHeader('Accept-Language', '')
            ->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('الصفحة غير موجودة')
            ->assertSee('dir="rtl"', false);
    }

    public function test_friendly_pages_exist_for_the_common_client_errors(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'en');

        $expected = [
            401 => 'Please sign in',
            403 => 'Access denied',
            419 => 'Page expired',
            429 => 'Too many requests',
        ];

        foreach ($expected as $status => $heading) {
            $this->get('/_test/abort/'.$status)
                ->assertStatus($status)
                ->assertSee($heading)
                ->assertSee('Back to home');
        }
    }

    public function test_500_page_is_standalone_and_translated(): void
    {
        $expected = [
            'ar' => 'حدث خطأ ما',
            'fr' => 'Une erreur est survenue',
            'en' => 'Something went wrong',
        ];

        foreach ($expected as $locale => $heading) {
            $this->withUnencryptedCookie('bimyon_locale', $locale)
                ->get('/_test/abort/500')
                ->assertStatus(500)
                ->assertSee($heading)
                ->assertSee('lang="'.$locale.'"', false)
                ->assertSee('BIMYON')
                // Standalone: none of the site layout (header, skip link, bottom navigation).
                ->assertDontSee('Skip to content')
                ->assertDontSee('<header', false);
        }
    }

    public function test_500_page_follows_the_lang_query(): void
    {
        $this->get('/_test/abort/500?lang=fr')
            ->assertStatus(500)
            ->assertSee('Une erreur est survenue')
            ->assertSee('lang="fr"', false);
    }

    public function test_503_page_is_standalone_and_translated(): void
    {
        $expected = [
            'ar' => 'سنعود قريبًا',
            'fr' => 'Nous revenons bientôt',
            'en' => 'We will be right back',
        ];

        foreach ($expected as $locale => $heading) {
            $this->withUnencryptedCookie('bimyon_locale', $locale)
                ->get('/_test/abort/503')
                ->assertStatus(503)
                ->assertSee($heading)
                ->assertDontSee('<header', false);
        }
    }

    public function test_api_errors_stay_json(): void
    {
        $this->getJson('/api/v1/no-such-endpoint')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');

        $this->get('/api/v1/no-such-endpoint')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_other_http_errors_use_the_standalone_layout(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'en')
            ->get('/_test/abort/405')
            ->assertStatus(405)
            ->assertSee('BIMYON')
            ->assertSee('Back to home')
            ->assertDontSee('<header', false);
    }
}
