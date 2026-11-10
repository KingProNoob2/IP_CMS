# API Documentation — IP_CMS

REST API backed by MySQL (utf8mb4) using pure PHP and PDO prepared statements.

---

## 1. Quick Start

### 1.1 Environment Setup
Copy [.env.example](file:///.env.example) to `.env` and set your MySQL credentials:
```bash
cp .env.example .env
```

Default variables in `.env`:
```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=app_db
DB_USER=root
DB_PASS=
APP_ENV=development
APP_TIMEZONE=UTC
```

### 1.2 Run Migrations
Creates the database `app_db` and tables `novinky` and `zvirata` idempotently:
```bash
php scripts/migrate.php
```

### 1.3 (Optional) Seed Sample Data
Populates initial sample entries for news and animals:
```bash
php scripts/seed.php
```

### 1.4 Start Local Development Server
```bash
php -S localhost:8000 -t public
```

### 1.5 Run Automated Test Suite
With the server running on `http://127.0.0.1:8000`:
```bash
./tests/api.sh
```

---

## 2. Architecture & Design Choices

- **No Framework / Zero External Dependencies**: Powered by native PHP and PDO with a lightweight ~80-line regex router ([`src/Router.php`](file:///src/Router.php)) and SPL autoloader ([`src/Autoloader.php`](file:///src/Autoloader.php)).
- **Character Set**: Strict `utf8mb4` with `utf8mb4_unicode_ci` everywhere (MySQL database, tables, PDO connection DSN, and JSON responses with `JSON_UNESCAPED_UNICODE`) to preserve Czech diacritics.
- **UUID Strategy**: RFC 4122 v4 UUIDs generated server-side in PHP using cryptographically secure `random_bytes(16)` via [`App\Utils\Uuid`](file:///src/Utils/Uuid.php).
- **Images**: Handled as URL/path strings (max 500 characters).
- **Price**: Stored in MySQL as `DECIMAL(10,2)` and cast to float in JSON output.
- **JSON Column (`prilohy`)**: Decoded into a PHP array in JSON responses, stored as JSON string in MySQL.

---

## 3. Field Mapping (API → Database)

### Novinky
| API Field (JSON) | DB Column | Type | Validation / Description |
|---|---|---|---|
| `UID` | `uid` | `CHAR(36)` | Set automatically by server (UUID v4) |
| `Title` | `title` | `VARCHAR(255)` | Required, string, non-empty |
| `Subtitle` | `subtitle` | `VARCHAR(255)` | Required, string, non-empty |
| `Content` | `content` | `TEXT` | Required, string, non-empty |
| `Přílohy` | `prilohy` | `JSON` | Optional, array of URL strings or `null` |
| `Timestamp` | `timestamp` | `DATETIME` | Set automatically by server (UTC) |

### Zvířata
| API Field (JSON) | DB Column | Type | Validation / Description |
|---|---|---|---|
| `UID` | `uid` | `CHAR(36)` | Set automatically by server (UUID v4) |
| `Name` | `name` | `VARCHAR(255)` | Required, string, non-empty |
| `Content` | `content` | `TEXT` | Required, string, non-empty |
| `Price` | `price` | `DECIMAL(10,2)` | Required, numeric, >= 0 |
| `Image` | `image` | `VARCHAR(500)` | Required on create, URL string <= 500 chars |
| `Stav` | `stav` | `ENUM(...)` | Required, one of `'available'`, `'reserved'`, `'sold'` |
| `Datum přidání` | `datum_pridani`| `DATETIME` | Set automatically by server (UTC) |

---

## 4. Endpoints & cURL Examples

### 4.1 Novinky (News)

#### `GET /api/novinky` — List all news
```bash
curl -i http://localhost:8000/api/novinky
```
**Response: `200 OK`**
```json
[
  {
    "uid": "c1a9c39e-4b62-4f10-9b6d-88b502476d01",
    "title": "Otevření nového pavilonu",
    "subtitle": "Přijďte se podívat na nová zvířata",
    "content": "Dnes jsme slavnostně otevřeli nový pavilon s moderním zázemím pro exotická zvířata.",
    "prilohy": [
      "/docs/program.pdf",
      "https://example.com/mapa.jpg"
    ],
    "timestamp": "2026-11-10 10:00:00"
  }
]
```

#### `GET /api/novinky/{uid}` — Single news
```bash
curl -i http://localhost:8000/api/novinky/c1a9c39e-4b62-4f10-9b6d-88b502476d01
```

#### `POST /api/novinky` — Create news
```bash
curl -i -X POST http://localhost:8000/api/novinky \
  -H "Content-Type: application/json" \
  -d '{
    "Title": "Den otevřených dveří",
    "Subtitle": "Vstup zdarma pro celou rodinu",
    "Content": "Přijďte v sobotu navštívit náš útulek a seznámit se se zvířaty.",
    "Přílohy": ["https://example.com/plakat.png"]
  }'
```
**Response: `201 Created`** with `Location: /api/novinky/{uid}` header.

#### `PUT /api/novinky/{uid}` — Update news
```bash
curl -i -X PUT http://localhost:8000/api/novinky/c1a9c39e-4b62-4f10-9b6d-88b502476d01 \
  -H "Content-Type: application/json" \
  -d '{
    "Title": "Aktualizovaný název akce",
    "Subtitle": "Nové informace",
    "Content": "Změna času začátku na 11:00.",
    "Přílohy": []
  }'
```

#### `DELETE /api/novinky/{uid}` — Delete news
```bash
curl -i -X DELETE http://localhost:8000/api/novinky/c1a9c39e-4b62-4f10-9b6d-88b502476d01
```
**Response: `204 No Content`**

---

### 4.2 Zvířata (Animals)

#### `GET /api/zvirata` — List all animals
Supported query parameters:
- `?stav=available|reserved|sold` (Filter by status)
- `?sort=price|datum_pridani` (Sort field)
- `?order=asc|desc` (Sort direction)

```bash
curl -i "http://localhost:8000/api/zvirata?stav=available&sort=price&order=asc"
```

#### `GET /api/zvirata/{uid}` — Single animal
```bash
curl -i http://localhost:8000/api/zvirata/d2b8d40f-5c73-4021-ac7e-99c613587e01
```

#### `POST /api/zvirata` — Create animal
```bash
curl -i -X POST http://localhost:8000/api/zvirata \
  -H "Content-Type: application/json" \
  -d '{
    "Name": "Blesk",
    "Content": "Mladý a aktivní pes.",
    "Price": 3500.00,
    "Image": "https://images.unsplash.com/photo-1517849845537-4d257902454a",
    "Stav": "available"
  }'
```
**Response: `201 Created`** with `Location: /api/zvirata/{uid}` header.

#### `PUT /api/zvirata/{uid}` — Update animal
```bash
curl -i -X PUT http://localhost:8000/api/zvirata/d2b8d40f-5c73-4021-ac7e-99c613587e01 \
  -H "Content-Type: application/json" \
  -d '{
    "Name": "Blesk",
    "Content": "Již rezervován novým majitelem.",
    "Price": 3500.00,
    "Image": "https://images.unsplash.com/photo-1517849845537-4d257902454a",
    "Stav": "reserved"
  }'
```

#### `DELETE /api/zvirata/{uid}` — Delete animal
```bash
curl -i -X DELETE http://localhost:8000/api/zvirata/d2b8d40f-5c73-4021-ac7e-99c613587e01
```
**Response: `204 No Content`**

---

## 5. Error Responses

- **400 Bad Request** (Malformed or missing JSON body):
  ```json
  {
    "error": "bad_request",
    "message": "Malformed JSON: Syntax error"
  }
  ```

- **404 Not Found** (Missing route or resource):
  ```json
  {
    "error": "not_found",
    "message": "Zvire with UID 'abc' not found."
  }
  ```

- **405 Method Not Allowed**:
  ```json
  {
    "error": "method_not_allowed",
    "message": "Method PATCH not allowed for /api/zvirata"
  }
  ```

- **422 Unprocessable Entity** (Validation Failure):
  ```json
  {
    "error": "validation_failed",
    "details": {
      "Price": "Price is required, must be numeric and non-negative.",
      "Stav": "Stav is required and must be one of: available, reserved, sold."
    }
  }
  ```

- **500 Internal Server Error**:
  ```json
  {
    "error": "internal_error",
    "message": "An unexpected server error occurred."
  }
  ```
  *(Stack trace details are automatically appended only when `APP_ENV != 'production'`)*.
