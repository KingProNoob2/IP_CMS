# Setup & Running Guide

## Prerequisites

- **PHP 8.1 or higher**
- PHP extensions:
  - `pdo`
  - `pdo_mysql`
  - `json`
- **MySQL 5.7+ / MariaDB 10.3+**

---

## 1. Local Configuration

1. Clone or copy the project:
   ```bash
   cd /path/to/IP_CMS
   ```

2. Copy the sample environment file:
   ```bash
   cp .env.example .env
   ```

3. Update `.env` with your database credentials:
   ```ini
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=app_db
   DB_USER=root
   DB_PASS=your_password
   APP_ENV=development
   ```

---

## 2. Initialize Database

Run the database migration to create the `app_db` database and its tables:
```bash
php scripts/migrate.php
```

Optionally seed sample news and animal records:
```bash
php scripts/seed.php
```

---

## 3. Running the Server

Start the built-in PHP development server targeting the `public/` directory:
```bash
php -S localhost:8000 -t public
```

---

## 4. Running Automated Tests

Run the test suite against the local server:
```bash
./tests/api.sh
```
