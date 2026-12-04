# Store readiness — BIMYON (one app for clients and professionals)

Legend: ✅ done in the repository · 🟡 you must provide / decide · ⛔ blocks submission until done.

There is a **single app**: at launch the user chooses **Client** or **Professional**. Clients browse, book and message professionals and browse real estate; professionals register with their services (description, price, address and city for each), get verified, answer requests, follow earnings and publish property listings. The role is fixed at sign-up; signing in opens the side that matches the account. The former "BIMYON Pro" app (`com.bimyou.provider`) no longer exists: its code lives in the app under `lib/pro/` and the old folder was archived in `_to_delete/`.

## Shared facts

| Item | Value |
|------|-------|
| Display name | BIMYON |
| Android application id | `com.bimyou.client` (permanent after the first store upload) |
| iOS bundle id | `com.bimyou.client` (set by `tool/prepare_ios.sh`) |
| Version | 1.0.0+1 (`pubspec.yaml`) — every upload needs a higher build number |
| Account deletion inside the app (Apple 5.1.1(v), Google Play policy) | ✅ Profile → Delete account, on both sides. Web page for the Play Console: `https://bimyou.ma/delete-account` |
| Release signing | 🟡 your upload keystore → `android/key.properties` (created by `scripts/build_release_aab.sh`) |
| API url baked in at build time, https only | ✅ `--dart-define-from-file=env/production.json` (`env/*.example.json` templates; app shows a config screen otherwise) |
| Support / legal links in the app | ✅ from `PRIVACY_POLICY_URL`, `TERMS_URL`, `SUPPORT_EMAIL`, `SUPPORT_URL` (hidden when unset) |
| Launcher icon / adaptive icon / splash | 🟡 `branding/README.md` → `bash tool/generate_branding.sh` |
| Fonts | 🟡 optional: bundle Figtree + Tajawal per `assets/google_fonts/README.md`, build with `BUNDLED_FONTS=true` |
| Language | Arabic (default), French, English in-app; provide store listings per language; iOS permission strings still English |

## Permissions actually used (and the explanation to give reviewers)

| Permission | Why |
|------------|-----|
| Location (while in use) | Clients: find pros nearby and fill the job address. Professionals: set base location / service area. Never in background. |
| Photo library (via the system picker, no permission declared on Android) | Chat attachments; professionals' verification documents and property-listing photos. |
| Camera | Declared on iOS only (image_picker); not requested on Android. |
| Notifications | Not requested: push is not implemented yet. When Firebase is added, add `POST_NOTIFICATIONS` (Android 13+) and the iOS push capability. |
| Internet | API. |

## Google Play

| Requirement | Status |
|-------------|--------|
| App name, short description (80), full description (4000) | 🟡 you write them (ar / fr / en) |
| Category | 🟡 suggestion: *House & Home* |
| Content rating questionnaire | 🟡 no user-generated public content; private chat between booking parties; real-estate listings are moderated before publication |
| Privacy policy URL | ✅ `https://bimyou.ma/privacy` |
| Data safety form | 🟡 declare: name, email, phone, address, precise location, photos/files (identity documents for professionals), messages, payment info handled by Stripe. Data encrypted in transit: yes (https only). Deletion: in-app + `https://bimyou.ma/delete-account` |
| Target API level, 64-bit, AAB | ✅ Flutter defaults (check on build) |
| App icon 512×512, feature graphic 1024×500, ≥2 phone screenshots | ⛔ 🟡 `branding/README.md` |
| Support email / website | 🟡 `contact@bimyou.ma`, `https://bimyou.ma` |
| Payments policy | 🟡 services are physical-world services paid to third parties, so Google Play Billing is not required — confirm with your lawyer |
| Browsing without an account | ✅ intentional: the client side opens on Home with no sign-in and only asks for an account when the user tries to book, chat or see bookings/notifications |
| App access (test accounts for reviewers) | 🟡 give **two** accounts: a client and an **approved** professional (a professional who is not approved only sees the verification screen). Create them on production; demo seeders never run there |

## Apple App Store

| Requirement | Status |
|-------------|--------|
| Apple Developer Program account | ⛔ yours |
| Bundle id registered, signing team | ⛔ Xcode → Signing & Capabilities |
| Name (30), subtitle (30), description, keywords, promo text | 🟡 |
| Category | 🟡 suggestion: *Lifestyle* |
| Age rating | 🟡 questionnaire |
| Privacy policy URL, support URL | ⛔ |
| App Privacy ("nutrition label") | 🟡 same data as the Play Data safety list |
| Export compliance | ✅ `ITSAppUsesNonExemptEncryption=false` is set by the bootstrap script |
| Permission strings | ✅ written by `tool/prepare_ios.sh` (location, photos, camera) |
| Sign in with Apple | not required: the app uses its own email/phone account, not third-party social login |
| Account deletion | ✅ |
| Demo accounts + notes for review | 🟡 one client, one approved professional |
| Icon 1024×1024, 6.7"/6.5" iPhone screenshots | ⛔ 🟡 |
| `flutter build ipa --release` | not run (no Xcode where the repo was prepared; run `bash tool/prepare_ios.sh` first) |

## Professional side specifics

* A professional who is not yet approved sees a verification screen and cannot accept jobs; tell reviewers to use an approved account.
* Professionals' identity documents are personal data: stored privately, visible only to the professional and to BIMYON staff in the admin panel. The privacy policy says so.
* Payments to professionals (payouts) are not automated yet — the admin "Payouts" screen is a report. Describe payout timing honestly in the store text.
* Real estate: Menu → *My property listings* (up to 12 photos, archive, reopen, delete) and *Property inquiries*. New and edited listings are reviewed by BIMYON before they go public: say so in the review notes. Publish 2–3 sample listings before review so reviewers do not see an empty screen.

## Build commands (production)

`env/production.json` is prepared with the real API (`https://bimyou.ma/api/v1`), the legal links and `contact@bimyou.ma`. Check it, then:

    bash scripts/build_release_aab.sh            # or: bash scripts/build_release_aab.sh 3   (build number)

* 🟡 `CURRENCY` must equal the backend's `STRIPE_CURRENCY`. Both default to EUR today; for dirhams set `STRIPE_CURRENCY=mad` in the server `.env` **and** `"CURRENCY": "MAD"` in `env/production.json`.
* 🟡 After deploying the backend run `php artisan migrate --force` (adds the city / service description and address columns) and `php artisan optimize:clear`.
