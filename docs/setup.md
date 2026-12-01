# Setup & Testing Guide

## Prerequisites

- **PHP 8.2+** with extensions: `pdo_mysql`, `pdo_sqlite` (for PHPUnit), `mbstring`, `fileinfo`, `openssl`, `dom`, `libxml`, `tokenizer`, `xml`, `ctype`, `json`
- **Composer 2+**
- **Node.js 20+** and **npm** (for building the Vue 3 + Vite frontend)
- **MySQL 8.0+** (or MariaDB 10.6+)

## Installation

1. **Install backend and frontend dependencies**:
   ```bash
   composer install
   npm install
   ```

2. **Create and configure `.env`**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Update the database and deployment settings in `.env`:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://cms.example.cz
   TRUSTED_HOSTS=
   SANCTUM_EXPIRATION=480

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=app_db
   DB_USERNAME=your_mysql_user
   DB_PASSWORD=your_mysql_password
   ```

3. **Create the MySQL database**:
   ```sql
   CREATE DATABASE IF NOT EXISTS app_db
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   ```

4. **Run migrations**:
   ```bash
   php artisan migrate
   ```

5. **Build the Vue 3 frontend assets**:
   ```bash
   npm run build
   ```

6. **Start the server and complete the first-run setup wizard**:
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser. You will be redirected to `/setup` to create your initial administrator account (password `8`–`128` characters) and optionally download the first batch of captured cats.

## Running the Animal Scraper

Scrape captured cats (all text and full-resolution pictures) from `https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/`:

```bash
# Scrape the first page (12 latest entries) and download pictures locally
php artisan scrape:animals --pages=1

# Scrape the first 5 pages
php artisan scrape:animals --pages=5

# Scrape all available pages
php artisan scrape:animals --all

# Scrape without downloading pictures locally (keep original frydekmistek.cz image URLs)
php artisan scrape:animals --pages=1 --no-images
```

You can also trigger scraping from the first-run wizard, from the web interface (`/zvirata` -> **Stáhnout z webu**), or via the API:

```bash
curl -X POST http://127.0.0.1:8000/api/zvirata/scrape \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"pages": 1, "download_images": true}'
```

To run the scheduled daily scrape automatically (`routes/console.php`), run Laravel's scheduler via cron:

```cron
* * * * * cd /path/to/IP_CMS && php artisan schedule:run >> /dev/null 2>&1
```

## Running in Development

Start Laravel (serves both the Vue 3 admin UI and `/api/*`):

```bash
php artisan serve
```

For frontend hot-reload during development, also run Vite in a second terminal:

```bash
npm run dev
```

## Running Tests & Security Checks

### 1. Automated PHPUnit Feature & Security Tests

Runs all test suites (`AuthTest`, `NovinkyTest`, `AnimalScraperTest`, `UserTest`, `AttachmentTest`, `SetupWizardTest`, `SecurityHardeningTest`, `ExampleTest`) offline against SQLite `:memory:` and faked HTTP/Storage:

```bash
php artisan test
```

### 2. Code Style & Dependency Audits

```bash
./vendor/bin/pint --test
composer audit
npm audit
```

### 3. Live cURL Integration Test (`tests/api.sh`)

```bash
# Terminal 1
php artisan serve --port=8000

# Terminal 2
./tests/api.sh
```
