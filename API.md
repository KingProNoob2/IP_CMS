# IP_CMS REST API Guide

Base URL (local development): `http://127.0.0.1:8000`

All API responses return `Content-Type: application/json` with unescaped UTF-8 (`JSON_UNESCAPED_UNICODE`) so Czech diacritics are preserved verbatim.

Cross-origin requests (CORS) are enabled on public read-only endpoints (`GET`/`HEAD`/`OPTIONS` on `/api/zvirata*`, `/api/novinky*`, and `/api/attachments/*`) via `config/cors.php` (`Access-Control-Allow-Origin: *`), while auth, setup, and write endpoints remain same-origin.

## First-Run Setup (No Hardcoded Users)

On a fresh database with no users, check setup status and create the initial administrator account:

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `GET` | `/api/setup/status` | Public | Returns `{"needs_setup": true}` when no user exists, `false` otherwise |
| `POST` | `/api/setup` | Public (one-time, 10 req/min) | Creates the initial user and returns a Sanctum token (`403` once any user exists) |

```bash
curl -X POST http://127.0.0.1:8000/api/setup \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "username": "your_admin",
    "name": "Správce",
    "password": "yourStrongPassword",
    "password_confirmation": "yourStrongPassword"
  }'
```

## Authentication (Laravel Sanctum)

- Public endpoints (`GET /api/setup/status`, `POST /api/setup` on fresh install, `GET /api/novinky`, `GET /api/novinky/{uid}`, `GET /api/zvirata`, `GET /api/zvirata/{uid}`, `GET /api/attachments/{filename}`, `POST /api/auth/login`) do not require a token.
- Protected endpoints (`POST`, `PUT`, `DELETE`, and all `/api/users` routes) require a Sanctum Bearer token (default lifetime `480` minutes via `SANCTUM_EXPIRATION`):
  ```
  Authorization: Bearer <token>
  ```

### Login

`POST /api/auth/login` (rate-limited: `10/min` per `username+IP`, `20/min` per IP)

```bash
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"username":"your_admin","password":"yourStrongPassword"}'
```

Response (`200 OK`):
```json
{
  "message": "Login successful",
  "token": "1|aBcDeFgHiJkLmNoPqRsTuVwXyZ...",
  "user": "your_admin"
}
```

### Logout

`POST /api/auth/logout` (protected)

```bash
curl -X POST http://127.0.0.1:8000/api/auth/logout \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json"
```

---

## Novinky (News Articles)

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `GET` | `/api/novinky` | Public | List articles ordered by `timestamp` descending; supports `?limit=` (default/max `200`) |
| `GET` | `/api/novinky/{uid}` | Public | Get a single article by UUID |
| `POST` | `/api/novinky` | Bearer | Create a new article (server sets `uid` and UTC `timestamp`) |
| `PUT` | `/api/novinky/{uid}` | Bearer | Update an existing article (`uid` and `timestamp` stay unchanged) |
| `DELETE` | `/api/novinky/{uid}` | Bearer | Delete an article (`204 No Content`) |

### Create Example

```bash
curl -X POST http://127.0.0.1:8000/api/novinky \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "Title": "Příliš žluťoučký kůň",
    "Subtitle": "Krátký podnadpis",
    "Content": "Podrobný text aktuality.",
    "Přílohy": ["/api/attachments/letak.pdf"]
  }'
```

Notes:
- Either `"Přílohy"` or `"prilohy"` is accepted in the request body (JSON array up to 25 items or `null`). Each entry must be a safe `https://`, `http://`, or `/api/attachments/<filename>` path.
- Passing `"Přílohy": null` on `PUT` explicitly clears existing attachments.
- Returns `201 Created` with a `Location: /api/novinky/{uid}` header.

---

## Zvirata (Scraped Animals from frydekmistek.cz)

Animals are scraped automatically (full text + all full-resolution pictures) from:
`https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/`

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `GET` | `/api/zvirata` | Public | List scraped animals ordered by `capture_date` DESC; supports `?search=` and `?limit=` (default/max `200`) |
| `GET` | `/api/zvirata/{uid}` | Public | Get a single scraped animal by UUID |
| `POST` | `/api/zvirata/scrape` | Bearer (5 req/min) | Trigger scraper (`pages`: 1-25, `download_images`: true/false) |

### Fetching from an External Website (Outside the CMS)

`GET /api/zvirata`, `GET /api/zvirata/{uid}`, and `GET /api/attachments/{filename}` are public and CORS-enabled. The `images` array contains full absolute URLs resolved against trusted hosts so external sites can render photos directly:

```js
const response = await fetch('http://127.0.0.1:8000/api/zvirata');
const animals = await response.json();
// animals[0].images[0] -> "http://127.0.0.1:8000/api/attachments/scraped-....jpg"
```

### Trigger Scrape Example

```bash
curl -X POST http://127.0.0.1:8000/api/zvirata/scrape \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"pages": 1, "download_images": true}'
```

Response (`200 OK`):
```json
{
  "message": "Scraping completed successfully.",
  "source": "https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/",
  "pages_scraped": 1,
  "animals_found": 12,
  "created": 12,
  "updated": 0,
  "images_downloaded": 18
}
```

### Example Scraped Animal (`GET /api/zvirata`)

```json
{
  "uid": "550e8400-e29b-41d4-a716-446655440000",
  "source_url": "https://www.frydekmistek.cz/odchycene-kocky/e-c-1385-26-samec/",
  "title": "Odchyt 06. 11. 2026: (E.č. 1385/26, samec)",
  "content": "nalezen v ul. Na Aleji, Frýdek",
  "capture_date": "2026-11-06",
  "images": ["http://127.0.0.1:8000/api/attachments/scraped-a1b2c3...jpg"],
  "source_images": ["https://www.frydekmistek.cz/wp-content/uploads/2026/11/fb-img-1794421196812.jpg"],
  "scraped_at": "2026-11-24 12:40:00"
}
```

---

## Users Management (Protected)

All `/api/users` endpoints require a valid Sanctum Bearer token. Password hashes are never returned.

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/users` | List all usernames |
| `GET` | `/api/users?user={username}` | Check if a username exists (`200` or `404`) |
| `POST` | `/api/users` | Create a user (`username`, `password` 8-128 chars); `409` if duplicate |
| `PUT` | `/api/users/{username}` | Update a user's password and revoke their existing Sanctum tokens |
| `DELETE` | `/api/users/{username}` | Delete user and revoke their Sanctum tokens (`409` for self-deletion or last remaining account) |

---

## Attachments

Files (both manual uploads and scraped animal pictures) are stored privately in `storage/app/private/attachments/`.

- **Allowed real MIME types (manual upload)**: `image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `text/plain`
- **Maximum size (manual upload)**: 5 MB (`5120 KB`)

### Upload (`POST /api/attachments`, protected, 30 req/min)

```bash
curl -X POST http://127.0.0.1:8000/api/attachments \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -F "file=@photo.jpg"
```

### Download (`GET /api/attachments/{filename}`, public)

Streams the stored file with `X-Content-Type-Options: nosniff`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; sandbox`, and CORS headers. Safe raster images (`image/jpeg`, `image/png`, `image/webp`) are served `inline`; `application/pdf` and `text/plain` force `Content-Disposition: attachment` to prevent inline execution on the CMS origin.

---

## Standard Error Responses

| Status | `error` Code | Meaning |
| --- | --- | --- |
| `400` | `bad_request` | Malformed or non-object JSON payload |
| `401` | `unauthorized` | Missing/invalid/expired Bearer token or invalid login credentials |
| `403` | `setup_completed` | First-run setup has already been completed |
| `404` | `not_found` | Route, record, user, or attachment does not exist |
| `405` | `method_not_allowed` | HTTP method not supported for this route |
| `409` | `conflict` | Username already exists, or attempted self-deletion / deleting last user |
| `422` | `validation_failed` | Request validation error (includes `details` object keyed by field) |
| `429` | `too_many_requests` | Rate limit exceeded on `/api/auth/login`, `/api/setup`, `/api/zvirata/scrape`, or `/api/attachments` |
| `500` | `internal_error` | Unexpected server error (debug details only when `APP_DEBUG=true`) |
| `502` | `upstream_error` | Failed to reach `www.frydekmistek.cz` during scraping |
