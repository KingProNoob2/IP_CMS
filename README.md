# IP_CMS (Laravel 13 + Vue 3)

REST API backend and Vue 3 admin interface built with **Laravel 13**, **Laravel Sanctum**, and **MySQL** (`utf8mb4`) for managing **Novinky** (news articles), **Scraped Animals** (captured cats scraped with full text and pictures from Frydek-Mistek Municipal Police), **Users**, and **Attachments**, with full Czech diacritics support.

## Key Features

- **First-Run Setup Wizard**: No hardcoded admin credentials. On a fresh database, opening the CMS automatically launches `/setup` (`GET /api/setup/status` + `POST /api/setup`) to create the initial administrator account (8-128 character password) and optionally run the first animal sync; the endpoint locks itself with `403` once the first user exists.
- **Laravel 13 Architecture**: Clean MVC controllers, Eloquent models with UUID v4 primary keys, Form Request validation, API Resources, and Artisan commands.
- **Automated Animal Scraper**: Scrapes captured cats (all text, capture dates, and all full-resolution pictures) from `https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/` via `php artisan scrape:animals` or `POST /api/zvirata/scrape` (rate-limited at 5/min), with strict SSRF host/redirect/size guards, local image caching, and daily scheduler integration.
- **Scoped Public Cross-Origin API (`config/cors.php`)**: External websites outside the CMS can fetch public read-only endpoints (`GET`/`HEAD`/`OPTIONS` on `api/zvirata*`, `api/novinky*`, and `api/attachments/*`) without authentication, with trusted-host absolute image URLs returned by `ScrapedAnimalResource`. Auth, setup, and write routes remain same-origin.
- **MySQL (`utf8mb4`) Storage**: Version-controlled database migrations preserving Czech diacritics end-to-end (`JSON_UNESCAPED_UNICODE`).
- **Sanctum Bearer Authentication & Hardening**: Stateless API tokens with configurable expiration (`SANCTUM_EXPIRATION`, default 480 min), rate-limited login (`10/min` per username+IP, `20/min` per IP), automatic token revocation on logout, password change, or user deletion, `409` self/last-user deletion guards, and global security headers (`SecurityHeaders` middleware).
- **Secure File Attachments**: Uploaded via `POST /api/attachments` (rate-limited at `30/min`) or downloaded by the scraper, validated by real MIME type, stored privately outside `public/` in `storage/app/private/attachments/`, and served with sandboxed CSP headers (`attachment` disposition for PDF/TXT, `inline` for raster images).
- **Consistent JSON Error Handling**: Unified `400`, `401`, `403`, `404`, `405`, `409`, `422`, `429`, `500`, and `502` JSON responses across all `/api/*` endpoints.
- **Automated Testing**: Full PHPUnit feature test suite (`php artisan test`) covering CRUD, scraper, setup wizard, and security hardening, plus a live cURL integration script (`tests/api.sh`).

## Requirements

- PHP 8.2+ with `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `dom`, `libxml` extensions
- Composer 2+
- Node.js 20+ and npm (for building the Vue 3 frontend)
- MySQL 8.0+ (or MariaDB 10.6+)

## Quick Start

```bash
# 1. Install dependencies
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate
# Edit .env with your MySQL credentials (DB_DATABASE=app_db, DB_USERNAME, DB_PASSWORD)

# 3. Create database tables
php artisan migrate

# 4. Build frontend assets and start the server
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser. Because no user exists yet, the **first-run setup wizard** (`/setup`) will open automatically so you can create your administrator account and optionally download the initial list of captured cats from `frydekmistek.cz`.

You can also run the animal scraper from the CLI at any time:

```bash
php artisan scrape:animals --pages=1
# Or scrape all pages:
# php artisan scrape:animals --all
```

## Running Tests

Run the automated PHPUnit test suite (runs offline against in-memory SQLite and faked HTTP/Storage):

```bash
php artisan test
```

Run the live cURL integration test against a running server:

```bash
php artisan serve
# In another terminal:
./tests/api.sh
```

## Documentation

- [API.md](API.md) - Quick API reference with cURL and external `fetch()` examples
- [docs/README.md](docs/README.md) - Documentation index
- [docs/architecture.md](docs/architecture.md) - Laravel project structure, scraper pipeline, and request lifecycle
- [docs/database.md](docs/database.md) - Migrations, Eloquent models, and schema
- [docs/api-reference.md](docs/api-reference.md) - Complete endpoint reference
- [docs/credentials.md](docs/credentials.md) - Authentication, first-run setup lock, Sanctum tokens, SSRF/upload security
- [docs/setup.md](docs/setup.md) - Detailed setup, scraping commands, and testing guide
