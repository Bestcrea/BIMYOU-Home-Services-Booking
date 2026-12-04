# BIMYOU — Home Services & Real-Estate Marketplace

**BIMYOU** (also written *BIMYON*) is a Moroccan marketplace that connects people with the professionals and agents they need: home-service tradespeople (plumbing, electricity, painting, carpentry, ironwork, aluminium, cleaning, plastering, construction…) and real-estate agents (houses, apartments, villas, riads, land for sale). Live website: <https://bimyou.ma>

*BIMYOU est une plateforme marocaine de mise en relation entre clients, professionnels du bâtiment / services à domicile et agents immobiliers.*

---

## What the platform does

**Three roles, one platform**

| Role | What they can do |
|---|---|
| **Client** | Browse trade categories, search and compare verified professionals, send a booking request, follow its status, chat, leave reviews, save favourites, browse real-estate listings and contact the advertiser. |
| **Professional** (tradesperson) | Create a profile and a service catalogue, receive and answer booking requests, manage jobs and earnings, chat with clients, collect reviews, get verified by the admin team. |
| **Real-estate agent** | Publish and manage property listings with photos, receive visit/contact requests, chat with prospects, get reviews. |

**Main features**

- Service categories with trade illustrations and a banner carousel on the home screen
- Booking lifecycle (request → accepted → in progress → completed / cancelled), disputes and reviews
- Real-estate listings with search, filters, favourites and visit requests
- In-app messaging: booking chats and direct conversations (start a new conversation by searching a professional or agent), photo attachments, unread badges
- Push notifications, e-mail notifications and OTP / password-reset flows
- Admin back-office (verification queue, bookings, properties, sliders, coupons, plans, payouts, contact messages)
- Public website (landing pages, pricing plans, pro/agent sign-up, contact form)
- Prices in Moroccan dirham (**MAD / DH**)

---

## Repository layout

```
bimyou-backend/   Laravel 11 backend: REST API v1, public website, admin back-office
bimyou_client/    Flutter mobile app (Client, Professional and Agent spaces)
docs/             Design spec, readiness checklists
branding/         Logos and store assets
scripts/          Build and test helper scripts
```

## Tech stack

| Part | Technologies |
|---|---|
| **Mobile app** | Flutter 3 / **Dart** (SDK ^3.11), Provider, `http`, `intl`, Google Fonts (Tajawal + Figtree), Android & iOS |
| **Backend / API** | **PHP 8.2+**, Laravel 11, Laravel Sanctum (token auth), Livewire 3 |
| **Web front-end** | Blade templates, Livewire, **Tailwind CSS 3**, Vite, **JavaScript** |
| **Database** | MySQL in production (SQLite for local/testing) |
| **Tooling** | **Bash** and **Python** helper scripts, PHPUnit and Flutter tests |

## Languages

**Programming languages used:** Dart, PHP, JavaScript, HTML/Blade, CSS (Tailwind), SQL, Bash, Python.

**Languages supported by the apps and the website:**

- 🇲🇦 **Arabic (العربية)** — full right-to-left layout
- 🇫🇷 **French (Français)**
- 🇬🇧 **English**

---

## Getting started

**Backend**

```bash
cd bimyou-backend
composer install
cp .env.example .env        # then fill in your own database / mail settings
php artisan key:generate
php artisan migrate
php artisan serve
```

**Mobile app**

```bash
cd bimyou_client
flutter pub get
cp env/staging.example.json env/development.json   # set your own API address
flutter run --dart-define-from-file=env/development.json
flutter analyze && flutter test
```

> Real environment files (`.env`, `env/production.json`), signing keys and uploaded user data are intentionally **not** part of this repository.

---

## Developer & contact

Designed and developed by **Marouan Bahtit** — **Bestcrea**

- 📞 Phone / WhatsApp: **+212 6 36 49 91 40** (0636499140)
- 🌐 Website: <https://www.bestcrea.com>
- ✉️ E-mail: <bahtitmarouan@gmail.com> · <contact@bestcrea.com>

© Bestcrea — all rights reserved.
