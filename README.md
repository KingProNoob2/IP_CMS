# IP_CMS (Laravel 13 + Vue 3)

REST API backend and Vue 3 admin interface built with **Laravel 13**, **Laravel Sanctum**, and **MySQL** (`utf8mb4`) for managing **Novinky** (news articles), **Scraped Animals** (captured cats scraped with full text and pictures from Frydek-Mistek Municipal Police), **Users**, and **Attachments**, with full Czech diacritics support.

## Key Features

- **Laravel 13 Architecture**: Clean MVC controllers, Eloquent models with UUID v4 primary keys, Form Request validation, API Resources, and Artisan commands.
- **Automated Animal Scraper**: Scrapes captured cats (all text, capture dates, and all full-resolution pictures) from `https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/` via `php artisan scrape:animals` or `POST /api/zvirata/scrape`, with local image caching and daily scheduler integration.
- **Public Cross-Origin API (`config/cors.php`)**: External websites outside the CMS can fetch `GET /api/zvirata`, `GET /api/zvirata/{uid}`, `GET /api/novinky`, and `GET /api/attachments/{filename}` directly without authentication, with full absolute image URLs returned by `ScrapedAnimalResource`.
- **MySQL (`utf8mb4`) Storage**: Version-controlled database migrations and seeders preserving Czech diacritics end-to-end (`JSON_UNESCAPED_UNICODE`).
- **Sanctum Bearer Authentication**: Stateless API tokens issued via `POST /api/auth/login` (rate-limited at 10 requests/minute), revoked on logout or user deletion.
- **Secure File Attachments**: Uploaded via `POST /api/attachments` or downloaded by the scraper, validated by real MIME type, and stored privately outside `public/` in `storage/app/private/attachments/`.
- **Consistent JSON Error Handling**: Unified `400`, `401`, `404`, `405`, `422`, `429`, `500`, and `502` JSON responses across all `/api/*` endpoints.
- **Automated Testing**: Full PHPUnit feature test suite (`php artisan test`) plus a live cURL integration script (`tests/api.sh`).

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

# 3. Create database tables and seed default admin user
php artisan migrate --seed

# 4. Scrape captured animals (pictures and full text) from frydekmistek.cz
php artisan scrape:animals --pages=1
# Or scrape all pages:
# php artisan scrape:animals --all

# 5. Build frontend assets and start the server
npm run build
php artisan serve
```

The CMS UI will be available at `http://127.0.0.1:8000` and the API at `http://127.0.0.1:8000/api`.

Default seeded admin credentials (override with `ADMIN_DEFAULT_PASSWORD` in `.env` before seeding):
- **Username**: `admin`
- **Password**: `password123`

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
- [docs/credentials.md](docs/credentials.md) - Authentication, Sanctum tokens, SSRF/upload security
- [docs/setup.md](docs/setup.md) - Detailed setup, scraping commands, and testing guide
