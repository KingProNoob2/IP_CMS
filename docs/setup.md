# Setup & Testing Guide

## Prerequisites

- **PHP 8.2+** with extensions: `pdo_mysql`, `pdo_sqlite` (for PHPUnit), `mbstring`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`
- **Composer 2+**
- **MySQL 8.0+** (or MariaDB 10.6+)

## Installation

1. **Install PHP dependencies**:
   ```bash
   composer install
   ```

2. **Create and configure `.env`**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Update the database credentials in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=app_db
   DB_USERNAME=your_mysql_user
   DB_PASSWORD=your_mysql_password
   ```

   Optional: override the default seeded admin password before seeding:
   ```env
   ADMIN_DEFAULT_PASSWORD=your_secure_password
   ```

3. **Create the MySQL database**:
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

```bash
php artisan serve
```

By default, Laravel listens at `http://127.0.0.1:8000`. Inspect registered routes at any time with:

```bash
php artisan route:list --path=api
```

## Running Tests

### 1. Automated PHPUnit Feature Tests (Recommended)

Runs all test suites (`AuthTest`, `NovinkyTest`, `ZvirataTest`, `UserTest`, `AttachmentTest`, `SeederTest`) against an isolated SQLite `:memory:` database and fake filesystem storage:

```bash
php artisan test
```

### 2. Live cURL Integration Test (`tests/api.sh`)

Tests a live running server over HTTP:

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
