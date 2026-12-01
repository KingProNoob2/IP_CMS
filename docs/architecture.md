# Architecture

IP_CMS is a RESTful backend and Vue 3 admin interface built on **Laravel 13** with **Laravel Sanctum** for stateless Bearer token authentication, **Eloquent ORM** for MySQL persistence, **Laravel Storage** for private attachment files, and a dedicated **Animal Scraper** service for `frydekmistek.cz`.

## Directory Layout

```text
IP_CMS/
├── app/
│   ├── Console/Commands/
│   │   └── ScrapeAnimalsCommand.php          # Artisan CLI: php artisan scrape:animals
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AttachmentController.php      # Upload & sandboxed download of private attachments
│   │   │   ├── AuthController.php            # Sanctum login & logout
│   │   │   ├── NovinkyController.php         # CRUD for news articles (bounded list)
│   │   │   ├── ScrapedAnimalsController.php  # Public read & authenticated scrape trigger
│   │   │   ├── SetupController.php           # One-time first-run administrator setup
│   │   │   └── UserController.php            # User account management with token revocation
│   │   ├── Middleware/
│   │   │   ├── EnsureValidJson.php           # Rejects malformed/non-object JSON with 400
│   │   │   ├── SecurityHeaders.php           # Global HTTP security headers & HTML CSP
│   │   │   └── UnescapedUnicodeJson.php      # Preserves UTF-8 Czech diacritics in JSON
│   │   ├── Requests/                         # Laravel FormRequest validators
│   │   │   ├── LoginRequest.php
│   │   │   ├── ScrapeAnimalsRequest.php
│   │   │   ├── SetupRequest.php
│   │   │   ├── StoreNovinkaRequest.php
│   │   │   ├── UpdateNovinkaRequest.php
│   │   │   ├── StoreUserRequest.php
│   │   │   ├── UpdateUserRequest.php
│   │   │   └── UploadAttachmentRequest.php
│   │   └── Resources/                        # JSON response transformers (unwrapped)
│   │       ├── NovinkaResource.php
│   │       └── ScrapedAnimalResource.php     # Resolves trusted full absolute image URLs
│   ├── Models/
│   │   ├── Novinka.php                       # Table: novinky (UUID v4 primary key)
│   │   ├── ScrapedAnimal.php                 # Table: scraped_animals (UUID v4 + search scope)
│   │   └── User.php                          # Table: users (Sanctum HasApiTokens)
│   ├── Providers/
│   │   └── AppServiceProvider.php            # Unwrapped resources & named rate limiters
│   ├── Rules/
│   │   └── SafeAttachmentUrl.php             # Validates http/https or /api/attachments/ URLs
│   └── Services/
│       └── AnimalScraperService.php          # HTML parser, pagination walker & image downloader
├── bootstrap/
│   └── app.php                               # SecurityHeaders, trustHosts, API middleware & JSON exceptions
├── config/
│   ├── app.php                               # APP_URL & TRUSTED_HOSTS configuration
│   ├── cors.php                              # Scoped CORS for public read-only API endpoints
│   └── sanctum.php                           # Sanctum token expiration (SANCTUM_EXPIRATION)
├── CSS/
│   └── universalni-globalni.css              # Shared base design tokens & typography
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/                           # users, personal_access_tokens, novinky, scraped_animals
│   └── seeders/                              # DatabaseSeeder (no hardcoded users)
├── public/
│   └── index.php                             # Single Laravel front controller
├── resources/
│   ├── css/app.css                           # CMS layout & component styles
│   ├── js/                                   # Vue 3 + Vite SPA (Setup wizard, Novinky, Odchycené kočky, Uživatelé)
│   └── views/app.blade.php                   # SPA entry Blade template
├── routes/
│   ├── api.php                               # All /api/* routes (public + auth:sanctum)
│   ├── console.php                           # Scheduled daily scrape command
│   └── web.php                               # SPA catch-all route (excluding /api/*)
├── storage/
│   └── app/private/attachments/              # Uploaded & scraped pictures (outside public/)
└── tests/
    ├── Feature/                              # PHPUnit feature & security tests (SQLite :memory:)
    └── api.sh                                # Live cURL integration test script
```

## Animal Scraper Pipeline (`AnimalScraperService`)

1. **Listing Crawl**: Starts at `https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/` and follows WordPress pagination links (`<a class="next page-numbers">`) up to the requested page limit. All outbound HTTP requests use `->withoutRedirecting()` and strict host/scheme/port validation (`https://www.frydekmistek.cz`, port `443`, no embedded credentials).
2. **Detail Page Extraction**: Visits each animal card's detail URL (capped at 5 MB HTML), parsing HTML safely via `DOMDocument` (`LIBXML_NONET`) to extract:
   - Full `<h1>` title and parsed `capture_date` (`YYYY-MM-DD`).
   - All text blocks (`li`, `p`, headings, captions, blockquotes) inside `.wysiwyg-content`.
   - All pictures inside `.wysiwyg-content`, picking the highest-resolution URL from `srcset` (falling back to `src`).
3. **Local Picture Caching**: Validates each downloaded image (capped at 10 MB) by real file bytes (`finfo` MIME check for JPEG/PNG/WebP), saves it as `storage/app/private/attachments/scraped-<sha256>.<ext>`, and skips already-downloaded images on future runs.
4. **Idempotent Upsert**: Matches records by unique `source_url` in `scraped_animals` so re-running the scraper updates existing entries without creating duplicates.

## Request Lifecycle

1. **Entry Point (`public/index.php`)**: Boots Laravel and passes incoming requests through the middleware pipeline in `bootstrap/app.php`.
2. **Global Security & Host Guards**:
   - `SecurityHeaders` adds `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, HSTS over HTTPS, and an HTML `Content-Security-Policy`.
   - `trustHosts()` validates the `Host` header against `APP_URL` and `TRUSTED_HOSTS`.
3. **Scoped CORS (`config/cors.php`)**: Laravel's `HandleCors` middleware adds `Access-Control-Allow-Origin: *` only on public read-only endpoints (`GET`/`HEAD`/`OPTIONS` for `/api/zvirata*`, `/api/novinky*`, and `/api/attachments/*`); auth, setup, and write routes remain same-origin.
4. **API Middleware**:
   - `EnsureValidJson` (prepended to `api`): Parses JSON bodies on `POST`/`PUT`/`PATCH` requests and returns HTTP `400` if JSON is malformed or is a scalar/non-empty list rather than a JSON object.
   - `TrimStrings`: Trims whitespace from string inputs automatically while leaving `password` and `password_confirmation` untouched.
   - `auth:sanctum`: Validates `Authorization: Bearer <token>` on all protected routes (tokens expire after `SANCTUM_EXPIRATION`, default `480` minutes).
   - Named rate limiters (`AppServiceProvider`): `login` (`10/min` per `username+IP`, `20/min` per IP), `throttle:10,1` on `/api/setup`, `scrape` (`5/min`), and `uploads` (`30/min`).
5. **Routing & Model Binding (`routes/api.php`)**: Matches routes under `/api/*` and resolves `{novinka}`, `{animal}`, and `{user}` automatically, returning JSON `404` when missing.
6. **Validation (`app/Http/Requests/*` & `app/Rules/*`)**: Dedicated Form Requests (including `SafeAttachmentUrl` on article attachments) return JSON `422` with `{"error": "validation_failed", "details": {...}}`.
7. **Controllers & Resources**: Controllers delegate persistence to Eloquent models and serialize output via `NovinkaResource` and `ScrapedAnimalResource` without a `data` wrapper (`JsonResource::withoutWrapping()`). `ScrapedAnimalResource` resolves relative attachment paths to full absolute URLs using only trusted hosts.
8. **Response Post-Processing & Error Handling**: `UnescapedUnicodeJson` preserves Czech diacritics verbatim (`JSON_UNESCAPED_UNICODE`), and `bootstrap/app.php` normalizes all `/api/*` errors into consistent JSON payloads.
