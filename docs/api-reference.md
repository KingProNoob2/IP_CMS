# API Reference

All endpoints live under `/api` and return `application/json` encoded with `JSON_UNESCAPED_UNICODE` (preserving Czech diacritics).

## Common Headers & CORS

- Requests with JSON bodies should include:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Protected routes require:
  - `Authorization: Bearer <token>` (tokens expire after `SANCTUM_EXPIRATION` minutes, default `480`)
- CORS is enabled strictly for public read-only endpoints (`GET`/`HEAD`/`OPTIONS` on `/api/zvirata*`, `/api/novinky*`, and `/api/attachments/*`) via `config/cors.php` (`Access-Control-Allow-Origin: *`); auth, setup, and write routes remain same-origin.

---

## 1. First-Run Setup & Authentication

### `GET /api/setup/status` (Public)

Reports whether the database has no users yet and requires first-run setup:

- `200 OK`: `{"needs_setup": true}` or `{"needs_setup": false}`

### `POST /api/setup` (Public, one-time, rate-limited: 10 req/min)

Creates the initial administrator account when no user exists in the database and returns a Sanctum Bearer token. Automatically locks itself once any user exists.

Request body:
```json
{
  "username": "your_admin",
  "name": "Správce",
  "password": "yourStrongPassword",
  "password_confirmation": "yourStrongPassword"
}
```

Field rules:
- `username`: required string, max 100 chars, regex `/^[a-zA-Z0-9._-]+$/`
- `name`: optional string, max 255 chars (defaults to `username`)
- `password`: required string, `8`–`128` chars, must match `password_confirmation`

Responses:
- `201 Created`:
  ```json
  {
    "message": "Initial setup completed successfully.",
    "token": "1|plainTextSanctumToken...",
    "user": "your_admin"
  }
  ```
- `403 Forbidden`: `{"error": "setup_completed", "message": "Initial setup has already been completed."}`
- `422 Unprocessable Entity`: Validation failed.
- `429 Too Many Requests`: Rate limit exceeded.

### `POST /api/auth/login` (Public, rate-limited: 10 req/min per `username+IP`, 20 req/min per IP)

Request body:
```json
{
  "username": "your_admin",
  "password": "yourStrongPassword"
}
```

- `200 OK`:
  ```json
  {
    "message": "Login successful",
    "token": "1|plainTextSanctumToken...",
    "user": "your_admin"
  }
  ```
- `401 Unauthorized`: Invalid username or password.
- `422 Unprocessable Entity`: Missing `username` or `password` (max `128` chars).
- `429 Too Many Requests`: Rate limit exceeded.

### `POST /api/auth/logout` (Protected)

Revokes the Bearer token used in the current request.

- `200 OK`: `{"message": "Logged out successfully."}`
- `401 Unauthorized`: Missing or invalid token.

---

## 2. Novinky (News)

### `GET /api/novinky` (Public, CORS-enabled)

Returns a JSON array of news articles ordered by `timestamp` descending.

Optional query parameter:
- `limit`: positive integer (default `200`, capped at `200`)

### `GET /api/novinky/{uid}` (Public, CORS-enabled)

Returns a single article or `404 Not Found`.

### `POST /api/novinky` (Protected)

Request body:
```json
{
  "Title": "Název článku",
  "Subtitle": "Podnadpis",
  "Content": "Hlavní text článku",
  "Přílohy": ["/api/attachments/file.pdf"]
}
```

Field rules:
- `Title`: required string, max 255 characters
- `Subtitle`: required string, max 255 characters
- `Content`: required string
- `Přílohy` (or `prilohy`): optional JSON array (max 25 items) or `null`; each item must be max 2048 chars and pass `SafeAttachmentUrl` (`https://`, `http://`, or `/api/attachments/[A-Za-z0-9._-]+`)

Response (`201 Created`, header `Location: /api/novinky/{uid}`):
```json
{
  "uid": "550e8400-e29b-41d4-a716-446655440000",
  "title": "Název článku",
  "subtitle": "Podnadpis",
  "content": "Hlavní text článku",
  "prilohy": ["/api/attachments/file.pdf"],
  "timestamp": "2026-11-24 12:00:00"
}
```

### `PUT /api/novinky/{uid}` (Protected)

Full update of `Title`, `Subtitle`, `Content`, and optionally `Přílohy` (or `prilohy`).
- `uid` and `timestamp` are preserved by the server.
- Passing `"Přílohy": null` explicitly clears stored attachments; omitting the key leaves existing attachments unchanged.
- Returns `200 OK` with updated resource, or `404 Not Found`.

### `DELETE /api/novinky/{uid}` (Protected)

Deletes the article and returns `204 No Content`, or `404 Not Found`.

---

## 3. Zvirata (Scraped Animals)

Scraped from `https://www.frydekmistek.cz/magistrat/mestska-policie/odchyceni-psi-a-kocky/odchycene-kocky/`.

### `GET /api/zvirata` (Public, CORS-enabled)

Returns scraped animals ordered by `capture_date` descending, then `scraped_at` descending. Accessible without authentication from external websites outside the CMS.

Optional query parameters:
- `search`: case-insensitive keyword filter matching `title` or `content`
- `limit`: positive integer (default `200`, capped at `200`)

Response item schema:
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

Note: `images` always returns full absolute URLs resolved against trusted hosts (`APP_URL` / `TRUSTED_HOSTS`) so external sites on other origins can render the images directly without Host-header spoofing risk.

### `GET /api/zvirata/{uid}` (Public, CORS-enabled)

Returns a single scraped animal record or `404 Not Found`.

### `POST /api/zvirata/scrape` (Protected, rate-limited: 5 req/min)

Triggers scraping of listing pages and their animal detail pages, upserting results by `source_url` and optionally caching full-resolution pictures locally.

Optional request body:
```json
{
  "pages": 1,
  "download_images": true
}
```

Field rules:
- `pages`: optional integer, `1` to `25` (default `1`)
- `download_images`: optional boolean (default `true`)

Responses:
- `200 OK`:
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
- `422 Unprocessable Entity`: Invalid `pages` or `download_images` value.
- `429 Too Many Requests`: Rate limit exceeded.
- `502 Bad Gateway`: Upstream site could not be fetched.

---

## 4. Users (All Protected)

### `GET /api/users`

- Without query params: returns `200 OK` `{"users": ["your_admin", "editor"]}`.
- With `?user={username}`: returns `200 OK` `{"user": "editor", "exists": true}` or `404 Not Found`.

### `POST /api/users`

Request body:
```json
{
  "username": "editor",
  "password": "strongPassword123"
}
```

Field rules:
- `username`: required string, max 100 chars, regex `/^[a-zA-Z0-9._-]+$/`
- `password`: required string, `8`–`128` chars

Responses:
- `201 Created`: `{"message": "User created successfully", "user": "editor"}`
- `409 Conflict`: `{"error": "conflict", "message": "User 'editor' already exists."}`
- `422 Unprocessable Entity`: Validation failed.

### `PUT /api/users/{username}`

Updates the user's password (`8`–`128` chars) and revokes existing Sanctum tokens for that user (keeping only the caller's current token when updating their own password).

Request body:
```json
{
  "password": "newStrongPassword123"
}
```

- `200 OK`: `{"message": "Password updated successfully", "user": "editor"}`
- `404 Not Found`: User does not exist.

### `DELETE /api/users/{username}`

Deletes the user and immediately revokes all their Sanctum Bearer tokens in `personal_access_tokens`. Deleting your own account or the last remaining user is rejected to keep the CMS locked against unauthenticated setup.

- `200 OK`: `{"message": "User deleted successfully", "user": "editor"}`
- `404 Not Found`: User does not exist.
- `409 Conflict`: Attempted self-deletion or deletion of the last remaining user account.

---

## 5. Attachments

### `POST /api/attachments` (Protected, rate-limited: 30 req/min)

- Request: `multipart/form-data` with field `file`
- Max size: `5120` KB (5 MB)
- Allowed real MIME types (inspected from file contents): `image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `text/plain`

Response (`201 Created`, header `Location: /api/attachments/{filename}`):
```json
{
  "filename": "550e8400-e29b-41d4-a716-446655440000.png",
  "original_name": "screenshot.png",
  "mime": "image/png",
  "size": 12480,
  "url": "/api/attachments/550e8400-e29b-41d4-a716-446655440000.png"
}
```

### `GET /api/attachments/{filename}` (Public, CORS-enabled)

Serves both manually uploaded attachments and locally cached scraped animal pictures (`scraped-<sha256>.<ext>`). Route regex restricts `{filename}` to `[A-Za-z0-9._-]+`, and the controller applies `basename()`.

Response headers:
- `Content-Type`: detected MIME type
- `X-Content-Type-Options: nosniff`
- `Access-Control-Allow-Origin: *`
- `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; sandbox`
- `Content-Disposition: attachment` for `text/plain` and `application/pdf`; `inline` for images.

Returns `404 Not Found` if the file does not exist.

---

## 6. Error Format

All API error responses use a consistent JSON structure:

```json
{
  "error": "error_code",
  "message": "Human-readable description."
}
```

Validation errors (`422`) return:

```json
{
  "error": "validation_failed",
  "details": {
    "Title": "The title field is required."
  }
}
```
