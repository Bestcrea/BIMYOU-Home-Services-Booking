# BIMYON — production readiness

Single source of truth for what is done in the repositories and what only the
owner can provide.

**How to read the status words.** *Implemented* = code/config exists in the repo.
*Tested* = automated tests exist **and have been run**. Nothing in this document
has been run: the environment that prepared the repositories had no PHP, Flutter
or Xcode. Every "tests exist" below therefore means *written, to be executed on
your machine* (section 2). *Blocked* = needs something only the owner can provide.

## 0. Readiness split

| | State |
|---|---|
| **Repository readiness** — everything that can be done without your credentials/assets | Implemented. Unverified until you run the commands in section 2. |
| **External configuration readiness** — credentials, assets, accounts, legal text | Not started by definition; section 1 lists every value and where it plugs in. |

## 1. Things only the owner can provide

| # | Item | Why it blocks | Where it plugs in (nothing else to code) |
|---|------|---------------|------------------------------------------|
| 1 | **Real card payments**: Stripe live keys **and** a client-side confirmation flow. The backend confirms with Stripe's *test* card (`pm_card_visa`); the gateway refuses `sk_live_`/`rk_live_` keys on purpose. | Customers cannot really be charged. | `STRIPE_KEY`/`STRIPE_SECRET` (test keys only today), `STRIPE_WEBHOOK_SECRET` (endpoint `POST /api/v1/webhooks/stripe`, disabled until set). Live card flow = Stripe SDK in `bimyou_client` + PaymentIntent confirmation; product decision needed (cards only? Apple/Google Pay?). |
| 2 | **SMS provider** for phone OTP. | Phone-only users cannot verify; in production SMS fails loudly with a 503 rather than pretending to send. | Implement `App\Contracts\SmsSender` (one `send($phone, $message)` method), add it to `config/bimyou.php → sms.drivers`, set `BIMYOU_SMS_DRIVER=<key>`, keep provider credentials in `.env`. |
| 3 | **SMTP / mail provider** | Email OTP + password-reset email. | `MAIL_*`. |
| 4 | **Push**: Firebase project + APNs key. | No push when the app is closed (in-app inbox works by polling). | `google-services.json`, `GoogleService-Info.plist`, `FIREBASE_CREDENTIALS_PATH`, `firebase_messaging` in both apps, real `PushServiceInterface`. |
| 5 | **Legal text + company info**: privacy policy, terms, support email/URL/hours. Nothing is invented; unset values are hidden, never replaced by placeholders. | Store listings, GDPR. | `bimyou-backend/resources/legal/{privacy,terms}.html`, `BIMYOU_SUPPORT_EMAIL`, `BIMYOU_SUPPORT_HOURS`, app `env/*.json` (`PRIVACY_POLICY_URL`, `TERMS_URL`, `SUPPORT_EMAIL`, `SUPPORT_URL`). Please also review the About page text ("France and Morocco") — it pre-dates the audit. |
| 6 | **Branding**: logo and palette are now supplied and applied (BIMYON). Still missing: store feature graphic, screenshots, and a proper multi-size website favicon. | Store listing. | Run `bash tool/generate_branding.sh` in each app to regenerate launcher icons/splash from `branding/*.png`. Website: `public/favicon.ico` was generated from the mark; replace if you have a designed one. The supplied logo's tagline mentions a construction/real-estate platform — confirm this matches the product scope or supply a different lockup. |
| 7 | **Android upload keystore** | Play upload. | `android/key.properties` (template provided). Without it, release builds are debug-signed and print a warning. |
| 8 | **Apple Developer account, bundle ids, team** | iOS build. | `bash tool/prepare_ios.sh`, then pick your Team in Xcode. |
| 9 | **Production server**: domain + TLS, MySQL, queue worker, Reverb host. | Everything. | `.env.production.example` (also `.env.staging.example`). Set `TRUSTED_PROXIES` when behind a load balancer. |
| 10 | **Font files** (Figtree for Latin, Tajawal for Arabic; both OFL). Not downloaded automatically. | Without them the apps fetch fonts from Google at runtime (privacy/offline). | Drop the files named in `bimyou_*/assets/google_fonts/README.md` there and build with `BUNDLED_FONTS=true`. |
| 11 | **First admin account** | No default admin exists in production (the demo seeder refuses to run there). | `php artisan bimyou:create-admin you@domain` (password prompted, min 12 chars). |
| 12 | **Business decision**: hourly services are charged as a single `base_price`. | Revenue logic. | `BookingAmountResolver`. |

## 2. Commands to run on your Mac (none were run before)

Backend (`bimyou-backend`):

```bash
composer install
vendor/bin/pint                    # CI runs `pint --test`; this auto-fixes style of the new files
php artisan test                   # includes the new suites listed in section 6
```

The app (`bimyou_client`, which now contains both the client and the professional sides):

```bash
flutter pub get                    # required: url_launcher/intl/etc. are not in pubspec.lock yet
dart format lib test               # several views were re-nested by hand
flutter analyze
flutter test
```

Environment files (copy the example, fill real values, never commit the copy):

```bash
cp env/production.example.json env/production.json   # same for staging/development
flutter run   --dart-define-from-file=env/development.json
flutter build appbundle --release --dart-define-from-file=env/production.json
flutter build apk       --release --dart-define-from-file=env/staging.json
bash tool/prepare_ios.sh && flutter build ipa --release --dart-define-from-file=env/production.json
```

A release build without an https `API_BASE_URL` shows a configuration screen instead of starting (by design).

## 3. Deploying the backend

1. Copy `.env.production.example` → `.env`, fill every value (`APP_DEBUG=false`, `BIMYOU_SMS_DRIVER=disabled` until an SMS provider exists, `BIMYOU_LOG_OTP_CODES=false`).
2. `php artisan key:generate`, `php artisan migrate --force`, `php artisan db:seed --force` (roles + categories only; demo data is skipped in production), `php artisan storage:link`, `php artisan bimyou:create-admin <email>`.
3. **Existing installs only:** `php artisan bimyou:privatize-uploads --dry-run`, then without the flag.
4. `php artisan config:cache route:cache view:cache`; run `queue:work` and `reverb:start` under a supervisor.
5. Stripe: create a webhook endpoint → `STRIPE_WEBHOOK_SECRET` (test mode only for now).
6. Docker: `docker compose up --build` (uses `docker/php.ini`: 12 MB uploads, errors hidden, opcache). Not run yet.

Environments: `development` (debug allowed, `log` SMS driver, localhost API in debug builds only) · `staging` (`.env.staging.example`, test Stripe keys, OTP codes in `storage/logs/otp.log`) · `production` (everything strict).

## 4. What is implemented

**Backend.** Private storage + authenticated, ownership-checked download routes with path-traversal guard; booking validation; payment row lock + Stripe idempotency per booking, live-key guard, signed webhook that records captures consistently; OTP: `OtpDeliveryService` (email via mailer, SMS via pluggable driver, 60 s resend cooldown, 10 min expiry, 5-attempt verify cap, codes only logged in local/testing), password-reset code cap and token revocation; auth rate limiting; suspended/deleted users lose access immediately; account deletion anonymises user, client address/coordinates, pro bio/coordinates/payout details/documents/services, notifications, sessions, reset tokens and files, and is blocked for staff accounts and open bookings; JSON errors for all `/api`; explicit CORS (no browser origin by default); `TRUSTED_PROXIES`; demo seeder gated; `bimyou:create-admin`; `.gitignore` covers `.env.*`; Docker/nginx/PHP hardening; contact page shows only configured details.

**Apps.** Network layer (timeouts, friendly errors for 400/401/403/404/409/422/429/5xx/malformed/empty, no sensitive logging, release builds silence `debugPrint`); a real 401 resets the session, **network failures never log the user out**; `403` at launch (suspended/deleted) invalidates the session; duplicate-tap guards on every pay/cancel/send/review/dispute/delete/accept/decline/complete action; `popOnce` for dialog buttons; back-navigation to Home from tabs; stale-response protection; document pre-validation (jpg/png/pdf ≤ 10 MB); verification banner and gated actions for unapproved pros; confirmation dialogs for destructive actions; account deletion; build-time legal/support links hidden when unset; branding/font/icon tooling that never fabricates assets; iOS bootstrap script; release-signing structure.

## 5. Known limitations (documented, not blockers)

* Apps poll instead of using Reverb sockets.
* Apps and public website are available in Arabic (default, RTL), French and English (hand-rolled `L10n`, no ARB). **All Arabic/French text is machine-written and needs a native-speaker review before release.** Server-side messages (validation, OTP, notifications) follow the request `Accept-Language`; Stripe/ops messages and the admin panel stay English; iOS permission strings are English only. Arabic dates use Latin digits by design.
* Booking form: if a user edits the address text after choosing a saved location, the saved coordinates are still sent (needs geocoding — product decision).
* The professional side can only pick images from the gallery; PDFs are accepted by the service/backend but there is no file picker (needs a dependency).
* Signing in with an account of the other side (a client account on the professional side or the reverse) opens the right side automatically; the side is chosen at launch and the role is fixed at sign-up.
* Earnings totals only cover loaded pages. Coupons are not connected to payment capture. No avatar upload UI.
* iOS: `ios/` folders do not exist until `tool/prepare_ios.sh` is run; notification/URL-scheme/Firebase plist entries are intentionally empty.
* `cupertino_icons` is unused; remove after `flutter pub get` if you want a smaller dependency list.

## 6. Test inventory (written; to be executed)

Backend: private-file auth/ownership/traversal, account deletion (client, pro, staff, open bookings), suspended access, OTP brute force and delivery, payment hardening (duplicate/retry/failure/webhook), create-admin command and production seeder guard, booking response fields.
Flutter (both apps): network layer (200/204/401/403/404/409/429/5xx/malformed/timeout/offline, no reset on network failure), `AuthService` (delete account, restore session keeps token on 5xx/offline and drops it on 401/403, logout always clears), booking model (client), widget boot test.

## 7. BIMYON restyle and languages (new, unverified)

The apps and public website were restyled to the supplied BIMYON mockups (blue `#021F94`, gold accent, floating bottom bar, Arabic RTL) without a compiler, so treat the result as **unbuilt**. Scope was restyle only: no real-estate, merchants, equipment, listings or favourites; sign-in stays phone + email.

Run, in order:

```bash
# backend
cd bimyou-backend
npm run build                      # public/build is stale: this is why the site looked unstyled
vendor/bin/pint && php artisan test

# the app (bimyou_client)
flutter pub get                    # pubspec.lock is stale: flutter_localizations + intl 0.20.x
dart format lib test
flutter analyze
flutter test
```

Decisions still open: Android/iOS ids remain `com.bimyou.*` (decide before the first store upload, they cannot change later); currency is EUR via `CURRENCY`/`AppConfig.currency` while the mockups show MAD "درهم"; the mockup photos/illustrations were not available as files (gradients and icons are used); the pricing page mentions "insurance" from older copy — confirm or remove; the website "chat through the app" wording.


## 8. Public website (completed, unbuilt)

Pages: home, services (search + category pages with sorting), professional public profiles (`/professionals/{id}`, approved + active only, no contact details), how it works, pricing, about, contact, FAQ (facts taken from the code only), legal pages, sign-in (email **or phone**), client/pro registration, OTP verification, forgot/reset password, `/account` (change password), dashboards, branded error pages (401/403/404/419/429/500/503), `sitemap.xml`, `robots.txt` (crawling allowed only when `APP_ENV=production`), Open Graph / JSON-LD. Languages: Arabic (default, RTL), French, English; the admin panel stays English.

Owner inputs for the website: `resources/legal/privacy[.ar|.fr|.en].html` and `terms[...]` (see `resources/legal/README.md`), `BIMYOU_SUPPORT_EMAIL`, `BIMYOU_APP_STORE_URL`, `BIMYOU_PLAY_STORE_URL` (store buttons appear only when set), a real `favicon.ico`. Confirm the hard-coded "City coverage" list on the home page (HomeController) and the About page wording about cities — they were not verified against the product. Not built on the web by design: online booking/chat (apps only), account deletion (apps), contact form.

Run: `npm run build`, `vendor/bin/pint && php artisan test` (all new website tests were written without being executed).


## 9. Real estate, plans, contact form, FAQ, logo (new, unbuilt)

Added after sections 7-8, written without PHP/Flutter and **not run**:

* **Real estate**: public `/properties`, provider space `/dashboard/properties`, admin `Properties` moderation, `/api/v1/properties` and `/api/v1/tradesperson/properties`. Listings are always moderated. Photos use `BIMYOU_UPLOADS_DISK` (run `php artisan storage:link` when it is `public`). One listing can carry up to 12 photos of 5 MB each in a single request, so `post_max_size` must be at least 64M and nginx/Apache must allow it (already set in `docker/php.ini` and `docker/nginx.conf`; on a shared host set it in the control panel). The Flutter apps have no real-estate screens yet (API only).
* **Plans** (admin `Plans`, informational, no payment) and **contact form** (`/contact`, admin `Messages`, e-mailed to `BIMYOU_SUPPORT_EMAIL`; needs working `MAIL_*`).
* **FAQ**: 51 questions in `App\Support\Faq`, all grounded in the code. The payment answers describe the flow as it exists: Stripe is still test-only (section 1, item 1), so do not announce online payment as live until that is done.
* **Database**: five new migrations (`2026_10_12_000001` to `000005`); `php artisan migrate --force` then `php artisan db:seed --force` (roles, categories incl. catering, plans; the demo seeders refuse to run in production). The suite has only ever targeted SQLite: run `php artisan test` once against a MySQL test database before go-live.
* **Logo**: master `branding/bimyon_logo.png`; `python3 scripts/generate_logos.py` regenerates the website, admin, favicon and both apps' icons.
* **Assets**: the new views use Tailwind classes that are not in the old `public/build`: run `npm run build` before uploading.
