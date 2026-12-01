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
│   │   │   ├── AttachmentController.php      # Upload & download private attachments
│   │   │   ├── AuthController.php            # Sanctum login & logout
│   │   │   ├── NovinkyController.php         # CRUD for news articles
│   │   │   ├── ScrapedAnimalsController.php  # Public read & authenticated scrape trigger
│   │   │   └── UserController.php            # User account management
│   │   ├── Middleware/
│   │   │   ├── EnsureValidJson.php           # Rejects malformed/non-object JSON with 400
│   │   │   └── UnescapedUnicodeJson.php      # Preserves UTF-8 Czech diacritics in JSON
│   │   ├── Requests/                         # Laravel FormRequest validators
│   │   │   ├── LoginRequest.php
│   │   │   ├── ScrapeAnimalsRequest.php
│   │   │   ├── StoreNovinkaRequest.php
│   │   │   ├── UpdateNovinkaRequest.php
│   │   │   ├── StoreUserRequest.php
│   │   │   ├── UpdateUserRequest.php
│   │   │   └── UploadAttachmentRequest.php
│   │   └── Resources/                        # JSON response transformers (unwrapped)
│   │       ├── NovinkaResource.php
│   │       └── ScrapedAnimalResource.php     # Resolves full absolute image URLs
│   ├── Models/
│   │   ├── Novinka.php                       # Table: novinky (UUID v4 primary key)
│   │   ├── ScrapedAnimal.php                 # Table: scraped_animals (UUID v4 + search scope)
│   │   └── User.php                          # Table: users (Sanctum HasApiTokens)
│   ├── Providers/
│   │   └── AppServiceProvider.php            # Calls JsonResource::withoutWrapping()
│   └── Services/
│       └── AnimalScraperService.php          # HTML parser, pagination walker & image downloader
├── bootstrap/
│   └── app.php                               # Middleware registration & API JSON exception handlers
├── config/
│   └── cors.php                              # Cross-origin access for external API consumers
├── CSS/
│   └── universalni-globalni.css              # Shared base design tokens & typography
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/                           # users, personal_access_tokens, novinky, scraped_animals
│   └── seeders/                              # DatabaseSeeder, UserSeeder
├── public/
│   └── index.php                             # Single Laravel front controller
├── resources/
│   ├── css/app.css                           # CMS layout & component styles
│   ├── js/                                   # Vue 3 + Vite SPA (Novinky, Odchycené kočky, Uživatelé)
│   └── views/app.blade.php                   # SPA entry Blade template
├── routes/
│   ├── api.php                               # All /api/* routes (public + auth:sanctum)
│   ├── console.php                           # Scheduled daily scrape command
│   └── web.php                               # SPA catch-all route (excluding /api/*)
├── storage/
│   └── app/private/attachments/              # Uploaded & scraped pictures (outside public/)
└── tests/
    ├── Feature/                              # PHPUnit feature tests (SQLite :memory:)
    └── api.sh                                # Live cURL integration test script
```

## Animal Scraper Pipeline (`AnimalScraperService`)

1. **Listing Crawl**: Starts at `https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/` and follows WordPress pagination links (`<a class="next page-numbers">`) up to the requested page limit.
2. **Detail Page Extraction**: Visits each animal card's detail URL, parsing HTML safely via `DOMDocument` (`LIBXML_NONET`) to extract:
   - Full `<h1>` title and parsed `capture_date` (`YYYY-MM-DD`).
   - All text blocks (`li`, `p`, headings, captions, blockquotes) inside `.wysiwyg-content`.
   - All pictures inside `.wysiwyg-content`, picking the highest-resolution URL from `srcset` (falling back to `src`).
3. **Local Picture Caching**: Validates each downloaded image by real file bytes (`finfo` MIME check for JPEG/PNG/WebP), saves it as `storage/app/private/attachments/scraped-<sha256>.<ext>`, and skips already-downloaded images on future runs.
4. **Idempotent Upsert**: Matches records by unique `source_url` in `scraped_animals` so re-running the scraper updates existing entries without creating duplicates.

## Request Lifecycle

1. **Entry Point (`public/index.php`)**: Boots Laravel and passes incoming requests through the middleware pipeline in `bootstrap/app.php`.
2. **CORS (`config/cors.php`)**: Laravel's `HandleCors` middleware adds `Access-Control-Allow-Origin: *` headers and handles `OPTIONS` preflight requests for `/api/*`, enabling external websites outside the CMS to fetch public endpoints.
3. **API Middleware**:
   - `EnsureValidJson` (prepended to `api`): Parses JSON bodies on `POST`/`PUT`/`PATCH` requests and returns HTTP `400` if JSON is malformed or is a scalar/non-empty list rather than a JSON object.
   - `TrimStrings`: Trims whitespace from string inputs automatically while leaving `password` untouched.
   - `auth:sanctum`: Validates `Authorization: Bearer <token>` on all protected routes.
   - `throttle:10,1`: Rate-limits `POST /api/auth/login` to 10 attempts per minute.
4. **Routing & Model Binding (`routes/api.php`)**: Matches routes under `/api/*` and resolves `{novinka}`, `{animal}`, and `{user}` automatically, returning JSON `404` when missing.
5. **Validation (`app/Http/Requests/*`)**: Dedicated Form Requests return JSON `422` with `{"error": "validation_failed", "details": {...}}`.
6. **Controllers & Resources**: Controllers delegate persistence to Eloquent models and serialize output via `NovinkaResource` and `ScrapedAnimalResource` without a `data` wrapper (`JsonResource::withoutWrapping()`). `ScrapedAnimalResource` resolves relative attachment paths to full absolute URLs based on the incoming request host.
7. **Response Post-Processing & Error Handling**: `UnescapedUnicodeJson` preserves Czech diacritics verbatim (`JSON_UNESCAPED_UNICODE`), and `bootstrap/app.php` normalizes all `/api/*` errors into consistent JSON payloads.
