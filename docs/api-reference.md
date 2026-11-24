# API Reference

All endpoints live under `/api` and return `application/json` encoded with `JSON_UNESCAPED_UNICODE` (preserving Czech diacritics).

## Common Headers

- Requests with JSON bodies should include:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Protected routes require:
  - `Authorization: Bearer <token>`

---

## 1. Authentication

### `POST /api/auth/login` (Public, rate-limited: 10 req/min)

Request body:
```json
{
  "username": "admin",
  "password": "password123"
}
```

- `200 OK`:
  ```json
  {
    "message": "Login successful",
    "token": "1|plainTextSanctumToken...",
    "user": "admin"
  }
  ```
- `401 Unauthorized`: Invalid username or password.
- `422 Unprocessable Entity`: Missing `username` or `password`.
- `429 Too Many Requests`: Rate limit exceeded.

### `POST /api/auth/logout` (Protected)

Revokes the Bearer token used in the current request.

- `200 OK`: `{"message": "Logged out successfully."}`
- `401 Unauthorized`: Missing or invalid token.

---

## 2. Novinky (News)

### `GET /api/novinky` (Public)

Returns a JSON array of all news articles ordered by `timestamp` descending.

### `GET /api/novinky/{uid}` (Public)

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
- `Přílohy` (or `prilohy`): optional JSON array or `null`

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

## 3. Zvirata (Animals)

### `GET /api/zvirata` (Public)

Query parameters (all optional and strictly whitelisted):
- `stav`: `available` | `reserved` | `sold`
- `sort`: `price` | `datum_pridani` (default `datum_pridani`)
- `order`: `asc` | `desc` (default `desc`)

Returns a JSON array of matching animal listings.

### `GET /api/zvirata/{uid}` (Public)

Returns a single animal listing or `404 Not Found`.

### `POST /api/zvirata` (Protected)

Request body:
```json
{
  "Name": "Gekončík noční",
  "Content": "Popis zvířete",
  "Price": 1500.50,
  "Image": "/api/attachments/photo.jpg",
  "Stav": "available"
}
```

Field rules:
- `Name`: required string, max 255 characters
- `Content`: required string
- `Price`: required numeric, between `0` and `99999999.99`
- `Image`: required string on create, max 500 characters
- `Stav`: required, one of `available`, `reserved`, `sold`

Response (`201 Created`, header `Location: /api/zvirata/{uid}`):
```json
{
  "uid": "550e8400-e29b-41d4-a716-446655440000",
  "name": "Gekončík noční",
  "content": "Popis zvířete",
  "price": 1500.5,
  "image": "/api/attachments/photo.jpg",
  "datum_pridani": "2026-11-24 12:00:00",
  "stav": "available"
}
```

### `PUT /api/zvirata/{uid}` (Protected)

Updates `Name`, `Content`, `Price`, `Stav`, and optionally `Image` (`nullable` / `sometimes`: omitting `Image` preserves the current value). `uid` and `datum_pridani` remain unchanged.

Returns `200 OK` with updated resource, or `404 Not Found`.

### `DELETE /api/zvirata/{uid}` (Protected)

Deletes the animal listing and returns `204 No Content`, or `404 Not Found`.

---

## 4. Users (All Protected)

### `GET /api/users`

- Without query params: returns `200 OK` `{"users": ["admin", "editor"]}`.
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
- `password`: required string, min 6 chars

Responses:
- `201 Created`: `{"message": "User created successfully", "user": "editor"}`
- `409 Conflict`: `{"error": "conflict", "message": "User 'editor' already exists."}`
- `422 Unprocessable Entity`: Validation failed.

### `PUT /api/users/{username}`

Request body:
```json
{
  "password": "newStrongPassword123"
}
```

- `200 OK`: `{"message": "Password updated successfully", "user": "editor"}`
- `404 Not Found`: User does not exist.

### `DELETE /api/users/{username}`

Deletes the user and immediately revokes all their Sanctum Bearer tokens in `personal_access_tokens`.

- `200 OK`: `{"message": "User deleted successfully", "user": "editor"}`
- `404 Not Found`: User does not exist.

---

## 5. Attachments

### `POST /api/attachments` (Protected)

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

### `GET /api/attachments/{filename}` (Public)

Route regex restricts `{filename}` to `[A-Za-z0-9._-]+`, and the controller applies `basename()` before reading from `storage/app/private/attachments/`.

Response headers:
- `Content-Type`: detected MIME type
- `X-Content-Type-Options: nosniff`
- `Content-Disposition: attachment` for `text/plain` (prevents inline script/HTML sniffing); `inline` for images/PDFs.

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
