---
Project: BIMYOU backend

Stack: PHP 8.3, Laravel 11, MySQL 8, Redis, Laravel Sanctum, Livewire 3,
Tailwind CSS (via Vite), Spatie Laravel-Permission, Laravel Reverb.

Architecture: one Laravel app serving three things —
 - Public website: routes/web.php, Blade + Tailwind
 - Admin panel: routes/web.php under /admin, Livewire components,
   gated by Spatie roles (admin, support, finance)
 - REST API for the Flutter app: routes/api.php, versioned under /api/v1,
   Sanctum token auth (stateless, no cookies)

Conventions:
 - PSR-12, strict_types where practical.
 - Form Requests for all validation, Policies for all authorization,
   API Resources for every JSON response — never return raw models.
 - Every model ships with a factory and a seeder.
 - Feature tests for every new API endpoint (Pest or PHPUnit, your call —
   pick one in Phase 1 and stay consistent).
 - Tailwind theme extended with brand colors:
   imperial-blue: #021F94, white-convolvulus: #F5F2F3.
 - Money stored in minor units (cents/centimes), never floats.
 - Status/enum-like columns use PHP backed enums, not free-text strings.

Core entities (full field list lives in the phase prompts below):
users, client_profiles, tradesperson_profiles, documents,
service_categories, tradesperson_services, bookings, messages,
payments, reviews, disputes, notifications.

If a prompt is ambiguous, stop and ask rather than guessing scope.
---
