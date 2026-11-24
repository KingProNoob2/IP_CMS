# Database Specification

## MySQL Database & Character Collation

- **Database Name**: `app_db`
- **Charset**: `utf8mb4`
- **Collation**: `utf8mb4_unicode_ci`

Czech characters (such as `ě`, `š`, `č`, `ř`, `ž`, `ý`, `á`, `í`, `é`, `ů`, `ú`) require `utf8mb4` encoding across:
1. The MySQL Database and Table definition.
2. The PDO connection string (`mysql:host=...;dbname=...;charset=utf8mb4`).
3. HTTP JSON responses (`JSON_UNESCAPED_UNICODE`).

---

## Schema Definition

### 1. `novinky` Table
Stores announcements and news posts.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `uid` | `CHAR(36)` | No | — | Primary Key (UUID v4) |
| `title` | `VARCHAR(255)` | No | — | Headline |
| `subtitle` | `VARCHAR(255)` | No | — | Short teaser |
| `content` | `TEXT` | No | — | Detailed news text |
| `prilohy` | `JSON` | Yes | `NULL` | Array of attachment URLs |
| `timestamp` | `DATETIME` | No | — | Publication date/time (indexed) |

### 2. `zvirata` Table
Stores animal shelter listings and profiles.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `uid` | `CHAR(36)` | No | — | Primary Key (UUID v4) |
| `name` | `VARCHAR(255)` | No | — | Animal name / breed |
| `content` | `TEXT` | No | — | Description |
| `price` | `DECIMAL(10,2)` | No | — | Adoption fee (numeric) |
| `image` | `VARCHAR(500)` | Yes | `NULL` | Image URL |
| `datum_pridani` | `DATETIME` | No | — | Creation date/time (indexed) |
| `stav` | `ENUM(...)` | No | `'available'` | `'available'`, `'reserved'`, `'sold'` (indexed) |

---

## Running Migrations

Execute the idempotent migration script from project root:
```bash
php scripts/migrate.php
```

To seed the initial sample entries:
```bash
php scripts/seed.php
```
