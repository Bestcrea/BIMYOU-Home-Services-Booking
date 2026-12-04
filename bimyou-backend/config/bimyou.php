<?php

declare(strict_types=1);
use App\Services\Sms\DisabledSmsSender;
use App\Services\Sms\LogSmsSender;

return [

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | Languages the apps and the public site can be served in (see the
    | SetLocale middleware). Arabic is the default for the web; API clients
    | choose with the Accept-Language header and get English without it.
    | The admin panel is always English.
    |
    */

    'locales' => ['ar', 'fr', 'en'],

    'default_locale' => env('BIMYOU_DEFAULT_LOCALE', 'ar'),

    /*
    |--------------------------------------------------------------------------
    | Platform fee
    |--------------------------------------------------------------------------
    |
    | Commission of BIMYON, in percent of the price typed by the professional.
    | It is ADDED on top of that price: base 100 DH + 10 % = 110 DH paid by
    | the client, 100 DH received by the professional. See App\Support\Pricing.
    |
    */

    'platform_fee_pct' => (float) env('BIMYOU_PLATFORM_FEE_PCT', 10),

    /*
    |--------------------------------------------------------------------------
    | Real estate commission
    |--------------------------------------------------------------------------
    |
    | Commission of BIMYON on the real estate branch (agents and listings), in
    | percent. It is separate from the services fee above (10 %): real estate
    | amounts are much larger, so the rate is 1 %. Shown to agents and visitors.
    |
    */

    'real_estate_fee_pct' => (float) env('BIMYOU_REAL_ESTATE_FEE_PCT', 1),

    /*
    |--------------------------------------------------------------------------
    | Uploads disk
    |--------------------------------------------------------------------------
    |
    | Disk used for documents and message attachments. Defaults to the local
    | public disk; switch to s3 by changing BIMYOU_UPLOADS_DISK in .env.
    |
    */

    'uploads_disk' => env('BIMYOU_UPLOADS_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Private disk
    |--------------------------------------------------------------------------
    |
    | Identity documents and chat attachments are personal data. They live on
    | this non-public disk and are only served through authenticated routes
    | (see DocumentFileController / MessageAttachmentController and the admin
    | file routes). Use a private S3 bucket in production if you scale beyond
    | one server.
    |
    */

    'private_disk' => env('BIMYOU_PRIVATE_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | One-time codes (OTP / password reset)
    |--------------------------------------------------------------------------
    |
    | log_codes: write issued codes to storage/logs/otp.log. Defaults to true
    | only for the local and testing environments; never enable it in production.
    |
    | sms.driver: which SmsSender sends phone codes. 'log' (development) writes
    | to the otp log, 'disabled' (production default) fails with a clear error.
    | To add a provider, create a class implementing App\Contracts\SmsSender,
    | add it to `drivers` below and set BIMYOU_SMS_DRIVER to its key; keep the
    | provider credentials in .env and read them with env()/config() inside
    | that class.
    |
    */

    /*
    | email.enabled: whether the platform may send e-mail codes (sign-up
    | verification, password reset). OFF in production until a real mailbox
    | and its SMTP settings exist; while off, the apps and the site say that
    | e-mail is unavailable and NEVER pretend that a code was sent. Turn it on
    | with BIMYOU_EMAIL_ENABLED=true once MAIL_* works (see docs/EMAIL_ACTIVATION.md).
    */

    /*
    | verification.required: whether a new account must confirm its e-mail /
    | phone with a one-time code before it can sign in. FALSE (default): no
    | verification at all; sign-up creates the account and signs the person in
    | straight away, and sign-in is e-mail + password only. The code machinery
    | stays in the code, dormant, and comes back with
    | BIMYOU_REQUIRE_CONTACT_VERIFICATION=true.
    */

    'verification' => [
        'required' => (bool) env('BIMYOU_REQUIRE_CONTACT_VERIFICATION', false),
    ],

    'email' => [
        'enabled' => (bool) env('BIMYOU_EMAIL_ENABLED', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
    ],

    'otp' => [
        'log_codes' => (bool) env('BIMYOU_LOG_OTP_CODES', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
    ],

    'sms' => [
        'driver' => env('BIMYOU_SMS_DRIVER', env('APP_ENV', 'production') === 'production' ? 'disabled' : 'log'),
        'drivers' => [
            'log' => LogSmsSender::class,
            'disabled' => DisabledSmsSender::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Public contact details
    |--------------------------------------------------------------------------
    |
    | Shown on the contact page. Defaults are the contact details given by the
    | owner; override them in .env if they change. Unset hours are not shown.
    |
    */

    'support_email' => env('BIMYOU_SUPPORT_EMAIL') ?: 'contact@bimyou.ma',
    // Private address of the administration (contact-form notifications and
    // other admin messages). Never shown on the public pages.
    'admin_email' => env('BIMYOU_ADMIN_EMAIL') ?: null,
    'support_phone' => env('BIMYOU_SUPPORT_PHONE') ?: '+212 719-199465',
    // International format without "+" or spaces (used for https://wa.me/<number>).
    'support_whatsapp' => env('BIMYOU_SUPPORT_WHATSAPP') ?: '212719199465',
    'support_city' => env('BIMYOU_SUPPORT_CITY') ?: 'Casablanca, Morocco',
    'support_hours' => env('BIMYOU_SUPPORT_HOURS'),

    /*
    |--------------------------------------------------------------------------
    | Property listings
    |--------------------------------------------------------------------------
    |
    | Limits for the real-estate module (properties and land published by
    | professionals). Listings are reviewed by the admin team before they
    | appear on the site. max_image_kb is the size limit of one photo.
    |
    */

    'properties' => [
        'max_per_user' => (int) env('BIMYOU_PROPERTIES_MAX_PER_USER', 50),
        'max_images' => (int) env('BIMYOU_PROPERTIES_MAX_IMAGES', 12),
        'max_image_kb' => (int) env('BIMYOU_PROPERTIES_MAX_IMAGE_KB', 5120),
        // Listings of approved professionals/agents go online at once (admin can still reject).
        'auto_publish' => (bool) env('BIMYOU_PROPERTIES_AUTO_PUBLISH', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Mobile app store links
    |--------------------------------------------------------------------------
    |
    | Shown on the public website (professional profiles) as "Get the app"
    | buttons. Leave unset until the apps are published: nothing is displayed
    | for an empty value.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Display currency
    |--------------------------------------------------------------------------
    |
    | ISO code amounts are shown in on the website, the admin panel and the
    | apps. The local service is priced in Moroccan dirhams, written "DH".
    | This only changes how amounts are displayed; the online payment
    | provider keeps its own STRIPE_CURRENCY setting.
    |
    */

    'currency' => env('BIMYOU_CURRENCY', 'MAD'),

    // Language the back office opens in until a staff member picks another one.
    'admin_locale' => env('BIMYOU_ADMIN_LOCALE', 'fr'),

    /*
    |--------------------------------------------------------------------------
    | Push notifications
    |--------------------------------------------------------------------------
    |
    | driver "log" (default) only writes to the log. Set BIMYOU_PUSH_DRIVER=fcm
    | and point BIMYOU_FCM_CREDENTIALS to the Firebase service-account JSON to
    | really deliver notifications to the phones.
    |
    */
    'push' => [
        'driver' => env('BIMYOU_PUSH_DRIVER', 'log'),
        'fcm_credentials' => env('BIMYOU_FCM_CREDENTIALS'),
    ],

    'app_store_url' => env('BIMYOU_APP_STORE_URL'),
    'play_store_url' => env('BIMYOU_PLAY_STORE_URL'),

];
