# IP_CMS

Lightweight CMS REST API backend powered by pure PHP and MySQL (PDO).

## Requirements
- PHP 8.1+ with `pdo_mysql` extension
- MySQL 5.7+ or MariaDB 10.3+

## Getting Started

1. **Configure Environment**:
   ```bash
   cp .env.example .env
   # Edit .env with your MySQL credentials
   ```

2. **Run Database Migrations**:
   ```bash
   php scripts/migrate.php
   ```

3. **(Optional) Seed Sample Data**:
   ```bash
   php scripts/seed.php
   ```

4. **Start Web Server**:
   ```bash
   php -S localhost:8000 -t public
   ```

5. **Run Integration Tests**:
   ```bash
   ./tests/api.sh
   ```

For full endpoint documentation and cURL examples, see [API.md](API.md).
