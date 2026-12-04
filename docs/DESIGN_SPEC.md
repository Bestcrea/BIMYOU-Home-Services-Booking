# BIMYON — design and translation spec

Source of truth for the restyle. The brand is **BIMYON** (apps: "BIMYON" and
"BIMYON Pro"). Mockups supplied by the owner define the look; they also show
sections that do **not** exist in the product (real estate, materials merchants,
equipment, "add listing", favourites, Google/Facebook sign-in). Those are out of
scope: do not build, stub or show them.

## 1. Look and feel

Premium, calm, rounded. White screens, deep imperial blue structure, gold accents, navy text.

| Token | Value | Use |
|---|---|---|
| `primary` | `#021F94` | Primary buttons, links, nav bar, selected states |
| `primaryDark` | `#0A1A6B` | Nav-bar gradient end, pressed |
| `gold` | `#C5A059` | Accent: active nav item, badges, stars, highlights |
| `goldSoft` | `#F6EEDB` | Soft gold chips / tags |
| `navy` | `#0B1F3A` | Headings, body text (`textPrimary`) |
| `textSecondary` | `#6B7280` | Captions |
| `background` | `#FFFFFF` | Scaffold |
| `surfaceSoft` | `#F2F5FC` | Soft panels, trust strip, input fill |
| `convolvulus` | `#F5F2F3` | Brand neutral (user palette) — alternate section background |
| `border` | `#E3E8F4` | Card/field borders |
| `success/warning/danger` | keep existing | Status |

Shape: card radius 20, button/field/chip radius 14, button height 52, 1px `border`
borders and a soft shadow `0 8 24 primary@8%`. Bottom navigation: floating dark-blue
(primary→primaryDark) rounded bar (radius 28, 12px side margin), white icons/labels,
active item gold. AppBar: white, navy foreground, centred title, no elevation, back
button as default (no blue bar). Home header: bell (gold unread badge) at the start,
`BrandLogo` (mark) centred.

Typography: Latin (fr/en) **Figtree**, Arabic **Tajawal** (Google Fonts; weights 400,
500, 700 only — never use w600 with Tajawal; map w600 to w700). Bundling follows the
existing `BUNDLED_FONTS` mechanism and `assets/google_fonts/README.md` (add the exact
Tajawal file names there).

Logo assets (real, supplied by owner): `assets/images/logo_full.png` (lockup with name and
tagline, transparent PNG), `assets/images/logo_mark.png` (building mark only).
`BrandLogo({size, full=false})` shows `logo_mark.png` (or the full lockup) with no tile
background; if the asset fails to load it falls back to a navy "B" monogram.
No illustrations or photos from the mockups are available as files: use gradients,
soft shapes and Material icons tinted `primary`/`gold` instead; never embed mockup images.

Components to provide (shared, under `lib/utils/components/`): `AppHeader` (home),
`BrandLogo`, `AppBottomBar`, `SectionCard`, `ProCard` (avatar/initials, verified tick,
gold rating star, city, 2-line description, primary "Contact/Book" button), `CategoryStrip`
(white rounded container, icon tiles + labels), `TrustStrip` (4 small icon+text items),
`PrimaryButton` / outlined / text variants, `AppTextField` (filled `surfaceSoft`, radius 14,
leading icon), `StatusBadge`, state views (empty/error/loading) — restyled, not rewritten.

## 2. Languages: Arabic (default), French, English — hand-rolled, no codegen

Why hand-rolled: it compiles without generated code and lets parallel work not collide.

* Languages `ar`, `fr`, `en`. Default = device language if supported, else **`ar`**.
  Persist the user's choice in `flutter_secure_storage` under key `app_locale`
  (read at splash/app start; failures fall back silently).
* Add `flutter_localizations: sdk: flutter` to `pubspec.yaml` (SDK package; user runs
  `flutter pub get`). `MaterialApp` gets `locale`, `supportedLocales`
  `[ar, fr, en]` and `GlobalMaterialLocalizations.delegate`,
  `GlobalWidgetsLocalizations.delegate`, `GlobalCupertinoLocalizations.delegate`.
  Text direction is then automatic (ar = RTL).
* `lib/l10n/l10n.dart`: `class L10n` with
  * `static String code` (current language code, set by the locale controller),
  * `static String tr(String key, [Map<String, Object?> args = const {}])`: looks up
    `strings[key][code]`, falls back to `en`, then to the key itself; replaces `{name}`
    placeholders from `args`,
  * `extension L10nContext on BuildContext { String tr(String key, [Map<String, Object?> args = const {}]) }`
    which reads `Localizations.localeOf(this)` (so widgets rebuild when the locale changes) and
    resolves with that language.
  Services and the network layer (no BuildContext) use `L10n.tr(...)`.
* `lib/l10n/locale_controller.dart`: `LocaleController extends ChangeNotifier`
  (`Locale locale`, `load()`, `setLanguage(String code)`), provided at the app root
  ABOVE the epoch-keyed provider tree so a session reset does not lose the language;
  it updates `L10n.code`.
* `lib/l10n/strings/<area>.dart` each export `const Map<String, Map<String, String>> <area>Strings`.
  `lib/l10n/strings.dart` merges them in one `final Map<..> strings = {...a, ...b}`.
  Pre-created areas (each owned by exactly one agent): `common`, `auth`, `home`,
  `discovery`, `booking`, `bookings`, `chat`, `notifications`, `profile`, `errors`,
  `validators`, `status` (+ provider app: `requests`, `earnings`, `services`,
  `verification`, `dashboard`). Keys are `area.screen.name`, e.g. `auth.login.title`.
  Every key MUST have all of `ar`, `fr`, `en`.
* Placeholders `{n}`, `{name}`; avoid plural grammar (phrase as "Reviews: {n}").
* Language switcher: a row "Language / اللغة / Langue" in the profile/menu screen
  (bottom sheet with the three languages written in their own script) and a compact
  switcher on the login/register screens.
* Formatting locale: use the UI language, except Arabic uses `fr` formatting patterns
  so digits stay Latin (Moroccan convention): helper `L10n.formatLocale`.
  Currency symbol/code stays driven by `AppConfig.currency` (do not hard-code MAD or EUR).
* RTL correctness: never use `EdgeInsets.only(left/right)`, `Alignment.centerLeft/Right`,
  `TextAlign.left/right`, `Positioned(left/right)`; use `EdgeInsetsDirectional`,
  `AlignmentDirectional`, `TextAlign.start/end`, `PositionedDirectional`. Email, phone,
  password, URLs, codes and amounts are forced `TextDirection.ltr` inside inputs (still
  `TextAlign.start`). Icons that imply direction use `matchTextDirection`.
* Server-supplied text (API error messages, booking descriptions, user content) is shown
  as received; the apps send `Accept-Language: <code>` on every request so the backend can
  localise its own messages.
* Do not translate brand names, currency codes or proper nouns. Arabic must be natural
  modern standard Arabic suitable for Morocco; French natural and polite ("vous").
  Mark nothing as machine-translated in code; the owner will have a native speaker review.

## 3. Brand rename

User-visible `BIMYOU` → `BIMYON` (and `BIMYOU Pro` → `BIMYON Pro`): app labels, UI text,
website, emails, docs. Do **not** rename Dart package names, folders, class names,
Android/iOS application ids (`com.bimyou.*`; flagged to the owner for a decision before
the first store upload) or env var names (`BIMYOU_*` keep working).

## 4. Rules for every agent

* Preserve behaviour, API contracts, duplicate-tap guards, session handling and tests.
  Keep existing public method names; update tests only when they assert English text.
* No new pub dependencies other than `flutter_localizations` (SDK).
* Dart ^3.11 syntax; run no tooling (none installed); re-read every edited region.
* Never fabricate legal text, credentials, photos or illustrations.

## 5. Guest browsing (client app): browse freely, sign in to act

Product decision: the **client** app needs no account to look around. This is
intentional (also for store review, see `STORE_READINESS.md`): the splash opens the
normal shell (`LandingView`, Home) for everyone; with no stored token, or a token the
server no longer accepts, the user is simply a guest. The login/register screens only
appear when a guest tries an account action, and afterwards the user continues exactly
where they stopped.

**Open to guests** (public endpoints, no token sent): Home (categories, sliders,
offers), discovery/search, a professional's profile and reviews, the language switcher
and the help/legal links in the Menu tab.

**The gate** (`lib/helper/auth_gate.dart`):

* `AuthGate.require(context, reasonKey: 'auth.gate.…', startOnRegister: false)` returns
  `true` at once when signed in. For a guest it pushes the existing sign-in flow
  (`LoginView` in gate mode: reason banner + back button, "Create an account", forgot
  password, OTP all unchanged), on a route named `AuthGate.routeName`, and resolves `true`
  after a successful sign-in or registration + OTP, `false` if the user backs out.
* On success the login / OTP screen calls `AuthGate.complete(context)`, which pops the whole
  flow back to the page that opened it. Reset password calls `AuthGate.returnToLogin` to come
  back to the gate's sign-in screen. Only one gate is open at a time (a second call returns `false`).
* Callers `await` it and continue only on `true`, checking `context.mounted`.
* Rules: never call an authenticated endpoint for a guest (no `loadBookings`, notifications,
  profile, chat), never read `currentUser!`. A guest request carries no `Authorization`
  header, so a 401 never fires `SessionEvents`. Services never load authenticated data at
  construction; the shell loads notifications and the profile when the user signs in.
* A sign-out, an expired session or an account deletion resets the app and lands on the guest Home.

**Gated actions** (reason key in brackets):

| Action | Behaviour |
|---|---|
| "Book" on a professional's profile and on a discovery card (`auth.gate.book`) | gate, then straight into `BookingFormView` for the same professional (`BookingFormView.open`) |
| Notification bell (`auth.gate.notifications`) | gate, then the notifications screen |
| Bookings tab (`auth.gate.bookings`) | guest empty state with a "Sign in / Create account" button instead of the list |
| Messages tab (`auth.gate.messages`) | same, with its own text |
| Menu tab: "Sign in" and "Create account" (`auth.gate.account`) | guest menu (welcome card, language, help/legal) with no address, password, sign-out or delete rows; "Create account" opens the gate on the register screen |

Chat and booking-detail screens are only reachable when signed in. A new feature that needs
an account must use `AuthGate.require` with its own `auth.gate.*` key (ar, fr, en).

