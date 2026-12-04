<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RoleSeeder::class);
    }

    protected function tearDown(): void
    {
        // Carbon keeps its locale in a static; do not leak it into other tests.
        Carbon::setLocale('en');

        parent::tearDown();
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string, 2: string}>
     */
    public static function apiLanguages(): array
    {
        return [
            'arabic' => [['Accept-Language' => 'ar'], 'ar', 'حقل كلمة المرور مطلوب.'],
            'french' => [['Accept-Language' => 'fr'], 'fr', 'Le champ mot de passe est obligatoire.'],
            'english' => [['Accept-Language' => 'en'], 'en', 'The password field is required.'],
            'regional tag and quality list' => [['Accept-Language' => 'fr-FR,fr;q=0.9,en;q=0.8'], 'fr', 'Le champ mot de passe est obligatoire.'],
            'upper case' => [['Accept-Language' => 'AR'], 'ar', 'حقل كلمة المرور مطلوب.'],
            'unsupported falls back to english' => [['Accept-Language' => 'de'], 'en', 'The password field is required.'],
            'first supported language wins' => [['Accept-Language' => 'de;q=0.9, fr;q=0.8'], 'fr', 'Le champ mot de passe est obligatoire.'],
            'header absent' => [[], 'en', 'The password field is required.'],
        ];
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('apiLanguages')]
    public function test_api_validation_messages_follow_accept_language(array $headers, string $locale, string $passwordMessage): void
    {
        $this->withHeaders($headers)
            ->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertHeader('Content-Language', $locale)
            ->assertJsonPath('errors.password.0', $passwordMessage);

        $this->assertSame($locale, app()->getLocale());
    }

    public function test_attribute_names_are_translated_in_dependent_rules(): void
    {
        // Headers set with withHeaders() stick for later requests in the same
        // test, so the request without the header goes first.
        $this->postJson('/api/v1/auth/login', [])
            ->assertJsonPath('errors.email.0', 'The email field is required when phone is not present.');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->postJson('/api/v1/auth/login', [])
            ->assertJsonPath('errors.email.0', 'حقل البريد الإلكتروني مطلوب عند عدم وجود رقم الهاتف.');

        $this->withHeaders(['Accept-Language' => 'fr'])
            ->postJson('/api/v1/auth/login', [])
            ->assertJsonPath('errors.phone.0', "Le champ numéro de téléphone est obligatoire quand adresse e-mail n'est pas présent.");
    }

    public function test_validation_summary_suffix_is_translated(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertJsonPath('message', 'The email field is required when phone is not present. (and 2 more errors)');

        $this->withHeaders(['Accept-Language' => 'fr'])
            ->postJson('/api/v1/auth/login', [])
            ->assertJsonPath('message', "Le champ adresse e-mail est obligatoire quand numéro de téléphone n'est pas présent. (et 2 autres erreurs)");
    }

    public function test_application_messages_are_translated(): void
    {
        $credentials = ['email' => 'nobody@example.test', 'password' => 'password12'];

        $this->postJson('/api/v1/auth/login', $credentials)
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The provided credentials are incorrect.');

        $this->withHeaders(['Accept-Language' => 'fr'])
            ->postJson('/api/v1/auth/login', $credentials)
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Les identifiants fournis sont incorrects.');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->postJson('/api/v1/auth/login', $credentials)
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'بيانات الدخول المُدخلة غير صحيحة.');
    }

    public function test_unauthenticated_message_is_translated(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');

        $this->withHeaders(['Accept-Language' => 'fr'])
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertHeader('Content-Language', 'fr')
            ->assertJsonPath('message', 'Non authentifié.');
    }

    public function test_verification_email_is_written_in_the_request_language(): void
    {
        $this->withHeaders(['Accept-Language' => 'fr'])
            ->postJson('/api/v1/auth/register/client', [
                'name' => 'Amina Benali',
                'email' => 'amina@example.test',
                'password' => 'password12',
                'phone' => '+212600000006',
                'address' => '12 rue des Orangers',
                'city' => 'Casablanca',
                'password_confirmation' => 'password12',
                'privacy_consent' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Inscription en attente de vérification.');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->postJson('/api/v1/auth/register/client', [
                'name' => 'Karim Idrissi',
                'email' => 'karim@example.test',
                'password' => 'password12',
                'phone' => '+212600000007',
                'address' => '12 rue des Orangers',
                'city' => 'Casablanca',
                'password_confirmation' => 'password12',
                'privacy_consent' => true,
            ])
            ->assertCreated();

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);

        $french = $messages->first()->getOriginalMessage();
        $this->assertSame('Votre code de vérification BIMYON', $french->getSubject());
        $this->assertStringContainsString('expire dans 10 minutes', $french->getTextBody());

        $arabic = $messages->last()->getOriginalMessage();
        $this->assertSame('رمز التحقق الخاص بك في BIMYON', $arabic->getSubject());
        $this->assertStringContainsString('خلال 10 دقائق', $arabic->getTextBody());
    }

    public function test_stored_notification_texts_are_rendered_in_the_readers_language(): void
    {
        $user = User::factory()->client()->create();

        Notification::factory()->for($user)->create([
            'type' => 'verification.approved',
            'payload' => [
                'title' => 'Verification update',
                'message' => 'Your account has been verified.',
                'title_key' => 'api.verification_update_title',
                'message_key' => 'api.verification_approved',
            ],
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'verification.approved')
            ->assertJsonPath('data.0.payload.message', 'Your account has been verified.');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'verification.approved')
            ->assertJsonPath('data.0.payload.title', 'تحديث حالة التحقق')
            ->assertJsonPath('data.0.payload.message', 'تم التحقق من حسابك.');

        $this->withHeaders(['Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.payload.message', 'Votre compte a été vérifié.');
    }

    public function test_web_defaults_to_arabic(): void
    {
        // PHPUnit's request carries "en-us,en" by default; a visitor whose
        // browser sends no language at all falls back to Arabic.
        $this->withHeader('Accept-Language', '')->get('/');

        $this->assertSame('ar', app()->getLocale());
        $this->assertSame('ar', Carbon::getLocale());
    }

    public function test_web_lang_query_parameter_selects_the_language(): void
    {
        $this->get('/?lang=fr');
        $this->assertSame('fr', app()->getLocale());

        $this->get('/?lang=en');
        $this->assertSame('en', app()->getLocale());
    }

    public function test_web_unsupported_lang_query_parameter_is_ignored(): void
    {
        $this->withHeader('Accept-Language', '')->get('/?lang=de');

        $this->assertSame('ar', app()->getLocale());
    }

    public function test_web_cookie_selects_the_language(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'fr')->get('/');

        $this->assertSame('fr', app()->getLocale());
    }

    public function test_web_query_parameter_beats_the_cookie(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'fr')->get('/?lang=en');

        $this->assertSame('en', app()->getLocale());
    }

    public function test_web_cookie_beats_accept_language(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'fr')
            ->withHeaders(['Accept-Language' => 'en-US,en;q=0.9'])
            ->get('/');

        $this->assertSame('fr', app()->getLocale());
    }

    public function test_web_uses_the_browser_language_when_the_visitor_has_not_chosen(): void
    {
        $this->withHeaders(['Accept-Language' => 'en-US,en;q=0.9'])->get('/');
        $this->assertSame('en', app()->getLocale());

        $this->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9'])->get('/');
        $this->assertSame('fr', app()->getLocale());

        $this->withHeaders(['Accept-Language' => 'ar-MA,ar;q=0.9'])->get('/');
        $this->assertSame('ar', app()->getLocale());
    }

    public function test_web_defaults_to_arabic_for_an_unsupported_browser_language(): void
    {
        $this->withHeaders(['Accept-Language' => 'de-DE,de;q=0.9'])->get('/');
        $this->assertSame('ar', app()->getLocale());

        $this->get('/');
        $this->assertSame('ar', app()->getLocale());
    }

    public function test_language_switch_returns_to_the_same_page_without_the_lang_parameter(): void
    {
        $this->withHeaders(['Referer' => url('/services?q=plumb&lang=ar')])
            ->get('/lang/fr')
            ->assertRedirect('/services?q=plumb')
            ->assertCookie('bimyon_locale', 'fr', false);
    }

    public function test_language_switch_never_redirects_to_another_site(): void
    {
        $this->withHeaders(['Referer' => 'https://evil.example/phish'])
            ->get('/lang/en')
            ->assertRedirect(route('home'));
    }

    public function test_language_switch_route_sets_the_cookie(): void
    {
        $this->get('/lang/fr')->assertRedirect()->assertCookie('bimyon_locale', 'fr', false);
    }

    public function test_web_responses_do_not_carry_a_content_language_header(): void
    {
        $this->get('/?lang=fr')->assertHeaderMissing('Content-Language');
    }

    public function test_admin_panel_stays_english(): void
    {
        $this->withUnencryptedCookie('bimyon_locale', 'ar')->get('/admin/login');

        $this->assertSame('en', app()->getLocale());
    }

    public function test_api_category_names_follow_the_accept_language_header(): void
    {
        \App\Models\ServiceCategory::factory()->create(['name' => 'Plumbers', 'slug' => 'plumbers']);

        $names = [
            'fr' => 'Plombiers',
            'ar' => 'سبّاكون',
            'en' => 'Plumbers',
        ];

        foreach ($names as $language => $expected) {
            $this->getJson('/api/v1/services/categories', ['Accept-Language' => $language])
                ->assertOk()
                ->assertJsonPath('data.0.name', $expected);
        }
    }
}
