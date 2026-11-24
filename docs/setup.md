# Setup & TestingTesting Guide

## Prerequisites

- **PHP 8.2+2+** withwith extensions: `pdo_mysql`, `pdo_sqlite` (for PHPUnit), `mbstring`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `ctype`,, `pdo_sqlite` (for PHPUnit), `mbstring`, `fileinfo`, `openssl`, `dom`, `libxml`, `tokenizer`, `xml`, `ctype`, `json`
- **Composer 2+**
- **MySQL 88.00+** (or(or MariaDB 10.66+))

## Installation## Installation

1. **Install**Install PHPPHP dependencies**dependencies**:
   ```bash
   composercomposer installinstall
   ```

2. **Create**Create andand configureconfigure `.env`**`.env`**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

      Update the database credentials in `.env`:
   ```env
   DB_CONNECTION=mysqlenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASEDB_DATABASE=app_db
   DB_USERNAMEDB_USERNAME=your_mysql_useryour_mysql_user
   DB_PASSWORDDB_PASSWORD=your_mysql_passwordyour_mysql_password
   ```

   Optional: override the default seeded admin password before seeding:
   ```env
   ADMIN_DEFAULT_PASSWORD=your_secure_password
   ```   Optional: override the default seeded admin password before seeding:
   ```env
   ADMIN_DEFAULT_PASSWORD=your_secure_password
   ```

33. **Create**Create the MySQL database**:
   ```sql
   CREATE DATABASE IF NOT EXISTS app_db
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   ```the MySQL database**:
   ```sql
   CREATE DATABASE IF NOT EXISTS app_db
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   ```

4. **Run migrations and seeders**:
   ```bash
   php artisan migrate --seed
   ```

   To run only a specific seeder:
   ```bash
   php artisan db:seed --class=UserSeeder
   php artisan db:seed --class=NovinkySeeder
   php artisan db:seed --class=ZvirataSeeder
   ```

## Running the Development Server

4. **Run migrations and seeders**:
   ```bash
   php artisan migrate --seed
   ```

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

ByYou default,can Laravelalso listenstrigger atscraping `httpoverHTTP as an authenticated user://127.0.0.1:8000`. Inspect registered routes at any time with:



```bash
curl artisan route:list --path=api-X POST http://1270.0.1:8000/api/zvirata/scrape \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"pages": 1, "download_images": true}'
```

## Running TestsTo run the scheduled daily scrape automatically (`routes/console.php`), run Laravel's scheduler via cron:

###```cron
* * * * * cd /path/to/IP_CMS && php artisanartisan testschedulerun>>/dev/null 2>&1
```

### 2. Live cURL Integration Test (`tests/api.sh`)## Running the Development Server

```bash
php artisan serve
```

By default, Laravel listens at `http://127.0.0.1:8000`. Inspect registered routes at any time with:

```bash
php artisan route:list --path=api
```

## Running Tests

### 1. Automated PHPUnit Feature Tests (Recommended)

Runs all test suites (`AuthTest`, `NovinkyTest`, `AnimalScraperTest`, `UserTest`, `AttachmentTest`, `SeederTest`) offline against an isolated SQLite `:memory:` database, faked HTTP responses, and fake filesystem storage:

```bash
php artisan test
```

### 2. Live cURL Integration Test (`tests/api.sh`)

Tests a live running server over HTTP (including a live 1-page scrape):

```bash
# Terminal 1
php artisan serve --port=8000

# Terminal 2
./tests/api.sh
```

You can override the target URL or credentials via environment variables:

```bash
BASE_URL=http://127.0.0.1:8000 ADMIN_USER=admin ADMIN_PASS=password123 ./tests/api.sh
```
