# IP_CMS REST API Guide

Base URL (local development): `http://127.0.0.1:8000`

All API responses return `Content-Type: application/json` with unescaped UTF-8 (`JSON_UNESCAPED_UNICODE`) so Czech diacritics are preserved verbatim.

Cross-origin requests (CORS) are enabled on `/api/*` via `config/cors.php` (`Access-Control-Allow-Origin: *`), allowing external websites outside the CMS to fetch public endpoints directly from the browser.

## Authentication (Laravel Sanctum)

- Public endpoints (`GET /api/novinky`, `GET /api/novinky/{uid}`, `GET /api/zvirata`, `GET /api/zvirata/{uid}`, `GET /api/attachments/{filename}`, `POST /api/auth/login`) do not require a token.
- Protected endpoints (`POST`, `PUT`, `DELETE`, and all `/api/users` routes) require a Sanctum Bearer token:
  ```
  Authorization: Bearer <token>
  ```

### Login

`POST /api/auth/login` (rate-limited to 10 requests per minute)

```bash
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"username":"admin","password":"password123"}'
```

Response (`200 OK`):
```json
{
  "message": "Login successful",
  "token": "1|aBcDeFgHiJkLmNoPqRsTuVwXyZ...",
  "user": "admin"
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
| `GET` | `/api/novinky` | Public | List all articles ordered by `timestamp` descending |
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
- Either `"Přílohy"` or `"prilohy"` is accepted in the request body (JSON array or `null`).
- Passing `"Přílohy": null` on `PUT` explicitly clears existing attachments.
- Returns `201 Created` with a `Location: /api/novinky/{uid}` header.

---

## Zvirata (Scraped Animals from frydekmistek.cz)

Animals are scraped automatically (full text + all full-resolution pictures) from:
`https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/`

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `GET` | `/api/zvirata` | Public | List scraped animals ordered by `capture_date` DESC; supports `?search=` and `?limit=` |
| `GET` | `/api/zvirata/{uid}` | Public | Get a single scraped animal by UUID |
| `POST` | `/api/zvirata/scrape` | Bearer | Trigger scraper (`pages`: 1-25, `download_images`: true/false) |

### Fetching from an External Website (Outside the CMS)

`GET /api/zvirata`, `GET /api/zvirata/{uid}`, and `GET /api/attachments/{filename}` are public and CORS-enabled. The `images` array contains full absolute URLs so external sites can render photos directly:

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
| `POST` | `/api/users` | Create a user (`username`, `password` min 6 chars); `409` if duplicate |
| `PUT` | `/api/users/{username}` | Update a user's password |
| `DELETE` | `/api/users/{username}` | Delete user and revoke all their Sanctum tokens |

---

## Attachments

Files (both manual uploads and scraped animal pictures) are stored privately in `storage/app/private/attachments/`.

- **Allowed real MIME types (manual upload)**: `image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `text/plain`
- **Maximum size (manual upload)**: 5 MB (`5120 KB`)

### Upload (`POST /api/attachments`, protected)

```bash
curl -X POST http://127.0.0.1:8000/api/attachments \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -F "file=@photo.jpg"
```

### Download (`GET /api/attachments/{filename}`, public)

Streams the stored file with `X-Content-Type-Options: nosniff` and CORS headers. Plain text files (`text/plain`) also set `Content-Disposition: attachment` to prevent inline execution.

---

## Standard Error Responses

| Status | `error` Code | Meaning |
| --- | --- | --- |
| `400` | `bad_request` | Malformed or non-object JSON payload |
| `401` | `unauthorized` | Missing/invalid Bearer token or invalid login credentials |
| `404` | `not_found` | Route, record, user, or attachment does not exist |
| `405` | `method_not_allowed` | HTTP method not supported for this route |
| `409` | `conflict` | Username already exists |
| `422` | `validation_failed` | Request validation error (includes `details` object keyed by field) |
| `429` | `too_many_requests` | Rate limit exceeded on `/api/auth/login` |
| `500` | `internal_error` | Unexpected server error (debug details only when `APP_DEBUG=true`) |
| `502` | `upstream_error` | Failed to reach `www.frydekmistek.cz` during scraping |
