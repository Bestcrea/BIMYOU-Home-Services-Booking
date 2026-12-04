# BIMYON client app (bimyou_client)

## Single app: client side + professional side

BIMYON ships as ONE app (`com.bimyou.client`). `main.dart` runs `lib/app/bimyou_root.dart`:

* First launch: `RoleChoiceApp` ("I'm a client" / "I'm a professional"). The choice is stored by `AppModeController` (`lib/app/app_mode.dart`, secure storage key `app_mode`).
* Client side = this `lib/` tree (`BimyouClientApp`, `helper/providers.dart`). Professional side = the former `bimyou_provider` app, kept as a self-contained tree under `lib/pro/` (`BimyouProApp`, `pro/helper/providers.dart`) with its own services, models, l10n and theme tokens. Pro files only import relative paths inside `lib/pro/` (plus the shared `lib/app/` widgets). Do not import client files from `lib/pro/` or the reverse: both define classes with the same names (`AuthService`, `AppColors`, `L10n`...).
* Both sides use the SAME secure-storage keys for the token (`bimyou_client_auth_token`) and the language (`app_locale`), so a session survives switching sides.
* Role is fixed at sign-up. After a sign-in / session restore, `AuthService._checkRole` compares the account role with the side that is open and, on a mismatch, `AppModeController.choose(...)` swaps the whole side (the token is already saved, so the other side restores the session on its splash).
* Shared UI lives in `lib/app/`: `PhoneField` (country picker with flags, dial code, search; built in, no dependency) and `countries.dart` (`PhoneNumbers.compose` builds the E.164 number sent to the API, default Morocco +212). It only uses the surrounding `Theme`, so both sides share it.
* Sign-up: client = name, phone, e-mail, address, city, password + confirmation (single step). Professional = 3 steps (account, profile, services); each service carries category, price type/price, description, address and city (`ServiceDraft`). The API (`POST auth/register/client|tradesperson`) requires these fields when called under `/api/*`.
* Adding a string used on both sides: add the same key to `lib/l10n/strings/*.dart` and `lib/pro/l10n/strings/*.dart`.


Stack: identical foundations to bimyou_provider — Flutter stable, `provider`
package for state, `http` behind a NetworkApiServices wrapper, Navigator 1.0
with slide-transition extensions. Do not diverge from these choices; the two
apps should feel like siblings.

Folder structure: same shape as bimyou_provider (views/, services/, models/,
data/network/, helper/, utils/components/, themes/). No separate
`view_models/` layer — views consume services directly via Provider, same
real-world decision bimyou_provider made despite an earlier planning doc
mentioning one.

Brand tokens (BIMYON — see /docs/DESIGN_SPEC.md, lib/themes/colors.dart):
 primary (Imperial Blue): Color(0xFF021F94) / primaryDark: Color(0xFF0A1A6B)
 gold: Color(0xFFC5A059) / goldSoft: Color(0xFFF6EEDB) / navy (text): Color(0xFF0B1F3A)
 background: white; surfaceSoft: Color(0xFFF2F5FC); convolvulus (neutral): Color(0xFFF5F2F3)
 success: Color(0xFF1F7A4D) / warning: Color(0xFF9C6218) / danger: Color(0xFFAC271F)

Languages: Arabic (default), French, English — hand-rolled in `lib/l10n/` (no codegen).
Widgets use `context.tr('area.screen.name')`; code without a BuildContext (services,
network layer) uses `L10n.tr(...)`. Every key needs ar, fr and en. The app sends
`Accept-Language` on every request. See /docs/DESIGN_SPEC.md section 2.

## Product shape

This app has NO "browse open jobs" concept — a client always requests a
*specific* tradesperson, found via search/browse (`DiscoveryView` →
`TradespersonProfileView` → `BookingFormView`). `StoreBookingRequest` accepts
an optional `tradesperson_id` and `BookingPolicy::isAssignedOrAcceptingPro`
does allow any pro to claim an unassigned pending booking, but there is no
backend endpoint that surfaces unassigned bookings to tradespeople (and
bimyou_provider's own AGENTS.md confirms it never built a "browse jobs"
screen), so that path is defensive backend code, not the real product flow.
This app always sends `tradesperson_id` on create.

## REAL API CONTRACT (base via --dart-define=API_BASE_URL)

Prefix all paths with `/api/v1`.

### Confirmed against bimyou-backend `routes/api.php`

Auth:
- POST /auth/register/client
- POST /auth/otp/verify
- POST /auth/otp/resend
- POST /auth/login
- POST /auth/logout
- GET  /auth/me
- PUT  /account/password
- POST /auth/password/forgot
- POST /auth/password/reset

Client profile (added this pass — see "Backend gap filled" below):
- GET/PUT /client/profile

Service discovery (public):
- GET /services/categories
- GET /services/tradespeople?category_id=&lat=&lng=&radius_km=
- GET /tradespeople/{user}
- GET /tradespeople/{user}/reviews?page=

Marketing/CMS (public):
- GET /marketing/sliders
- GET /marketing/offers
- POST /coupons/validate

Bookings (auth required):
- POST /bookings
- GET  /client/bookings?status=
- GET  /bookings/{id}
- PUT  /bookings/{id}/status   (client may only ever send `cancelled`)
- POST /bookings/{id}/pay
- POST /bookings/{id}/review
- POST /bookings/{id}/dispute
- GET/POST /bookings/{id}/messages

Notifications:
- GET /notifications
- POST /notifications/{id}/read

### Backend gap filled this pass

`client_profiles` (table + model) existed, but there was no controller/route
to read or update it — only `/tradesperson/profile` existed. Added
`ClientProfileController` (`show`/`update`), `ClientProfilePolicy`,
`UpdateClientProfileRequest`, the two routes above, and
`tests/Feature/ClientProfileTest.php` (3 tests). Needs `php artisan test` on
the user's machine to confirm — this session has no PHP runtime.

### Known API limitation this app works around

`BookingResource` doesn't expose whether a booking has already been paid or
reviewed, and `BookingPolicy::pay`/`review` only check `status ===
completed`. So `Booking.canPay`/`canReview` show the action whenever status
is `completed`, and `BookingDetailView` hides the button locally after a
successful call *for that session* rather than persisting the fact. A second
app launch will show the button again even if already paid/reviewed; the
server correctly rejects the retry (4xx), and the error is surfaced via a
SnackBar. A real fix would add `payment`/`reviewed` flags to `BookingResource`
— out of scope for this pass, flagging here rather than silently guessing.

Auth token: Bearer, flutter_secure_storage.

Conventions: same as bimyou_provider — explicit loading/empty/error state on
every screen, no silent catches, no cleartext HTTP outside debug.

Realtime: same decision as bimyou_provider — Reverb broadcasts exist on the
backend but this app does not open a live socket (no `pusher_channels_flutter`
dependency added). Chat/notifications/bookings screens poll on pull-to-refresh
and screen focus instead.

Coupons: `CouponService`/`POST /coupons/validate` are wired up but not
used by any screen. Reason: the endpoint takes an arbitrary
`booking_amount` you supply yourself, and `POST /bookings/{id}/pay` does
not accept a coupon code at all — `PaymentService::capture()` has no such
parameter, and `BookingResource` doesn't expose a price. There is no real
amount to discount before capture and no way to tell the backend which
coupon to apply at capture time, so wiring this into checkout would be
cosmetic at best. Left as infrastructure for whenever the backend adds
that linkage, same spirit as bimyou_provider leaving Reverb constants
unused pending a real socket connection.

Location: no Google Maps API key configured, so "use current location" via
`geolocator` stands in for a map picker everywhere a location is needed
(booking address, default address) — same choice as bimyou_provider.


## Production-readiness changes (final audit) — read before editing

* Network layer: every failure becomes an `AppException` whose `toString()` is a user-presentable message (no prefixes/request names). A 401 on an authenticated request fires `SessionEvents.notifyExpired()`; the app root (`helper/providers.dart`) wipes the token, rebuilds the provider tree under a new key and the splash opens the app on Home as a guest. Sign-out and account deletion use the same mechanism — never navigate to the login screen manually after them.
* Guest browsing: see "Guest browsing" in `/docs/DESIGN_SPEC.md` (section 5). Anything that needs an account must go through `AuthGate.require`; never call an authenticated endpoint for a guest.
* `ApiUrls.baseUrl` only falls back to localhost in debug builds. A release build without an https `API_BASE_URL` shows `ConfigErrorApp`. Other build flags: `PRIVACY_POLICY_URL`, `TERMS_URL`, `SUPPORT_EMAIL`, `CURRENCY` (default EUR) — see `helper/app_config.dart`.
* Money: the API sends minor units; always format with `Money.format`.
* Booking payload now includes `amount`, `is_paid`, `has_review` (single-booking endpoints carry `amount`).
* `DELETE /account` (password required) anonymises the account; blocked while bookings are open.
* Chat attachments are served by `GET /bookings/{id}/messages/{message}/attachment` (Bearer token required) — never use `attachment_path` as a public URL.
* Application id is `com.bimyou.client`; app label "BIMYON". iOS is generated by `tool/prepare_ios.sh`.
* See `/docs/PRODUCTION_READINESS.md` and `/docs/STORE_READINESS.md` at the repo root.


## Real estate (property listings)

Public API (no account): `GET /properties` (filters `listing_type`, `property_type`,
`city`, `q`, `min_price`, `max_price` in minor units, `min_surface`, `bedrooms`,
`sort` = newest|price_asc|price_desc|surface_desc, `per_page`, `page`),
`GET /properties/{id}`, `GET /properties/options`,
`POST /properties/{id}/inquiries` (type message|visit, name, email or phone,
message >= 10 chars, `preferred_at` required for a visit; the Bearer token, when
present, lets the backend fill the contact details of the account).

Code: `models/property.dart`, `services/property_service.dart` (paginated list,
`fetch`, `sendInquiry`), `helper/property_format.dart`, `utils/components/property_card.dart`,
`views/properties/*`. Entry points: the card on Home and the category
"Land & Houses for Sale" (`ServiceCategory.isRealEstate`), which open
`PropertiesView` instead of the tradespeople search. Prices are shown in the
currency the API reports for the listing. The owner's contact details are never
returned: visitors write through the inquiry endpoint.
