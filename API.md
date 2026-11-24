# IP_CMS REST API Guide

Base URL (local development): `http://127.0.0.1:8000`

All API responses return `Content-Type: application/json` with unescaped UTF-8 (`JSON_UNESCAPED_UNICODE`) so Czech diacritics are preserved verbatim.

## Authentication (Laravel Sanctum)

- Public endpoints (`GET /api/novinky`, `GET /api/zvirata`, `GET /api/attachments/{filename}`, `POST /api/auth/login`) do not require a token.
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

## Zvirata (Animal Listings)

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `GET` | `/api/zvirata` | Public | List animals; supports `?stav=`, `?sort=`, `?order=` |
| `GET` | `/api/zvirata/{uid}` | Public | Get a single animal by UUID |
| `POST` | `/api/zvirata` | Bearer | Create a listing (server sets `uid` and UTC `datum_pridani`) |
| `PUT` | `/api/zvirata/{uid}` | Bearer | Update a listing (`Image` is optional; omitting preserves current value) |
| `DELETE` | `/api/zvirata/{uid}` | Bearer | Delete a listing (`204 No Content`) |

### Query Parameters (`GET /api/zvirata`)

- `stav`: `available` | `reserved` | `sold` (unrecognized values are safely ignored)
- `sort`: `price` | `datum_pridani` (default: `datum_pridani`)
- `order`: `asc` | `desc` (default: `desc`)

### Create Example

```bash
curl -X POST http://127.0.0.1:8000/api/zvirata \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "Name": "Gekončík noční",
    "Content": "Zdravý jedinec z vlastního odchovu.",
    "Price": 1500.50,
    "Image": "/api/attachments/gekon.jpg",
    "Stav": "available"
  }'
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

Files are stored privately in `storage/app/private/attachments/` with random UUID filenames.

- **Allowed real MIME types**: `image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `text/plain`
- **Maximum size**: 5 MB (`5120 KB`)

### Upload (`POST /api/attachments`, protected)

```bash
curl -X POST http://127.0.0.1:8000/api/attachments \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -F "file=@photo.jpg"
```

Response (`201 Created` + `Location` header):
```json
{
  "filename": "550e8400-e29b-41d4-a716-446655440000.jpg",
  "original_name": "photo.jpg",
  "mime": "image/jpeg",
  "size": 48120,
  "url": "/api/attachments/550e8400-e29b-41d4-a716-446655440000.jpg"
}
```

### Download (`GET /api/attachments/{filename}`, public)

Streams the stored file with `X-Content-Type-Options: nosniff`. Plain text files (`text/plain`) also set `Content-Disposition: attachment` to prevent inline execution.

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
