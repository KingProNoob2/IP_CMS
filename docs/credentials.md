# Credentials & Authentication Guide

## 1. Storage Location & Git Ignore

All user data and authentication tokens are kept in the `data/` directory:
- `data/credentials.json` — User accounts and password hashes.
- `data/tokens.json` — Active Bearer tokens.
- `data/attachments/` — Uploaded user files and media.

The entire `data/` directory is git-ignored, ensuring private data is never committed.

---

## 2. Password Hashing

Passwords are never stored in plaintext. They are hashed using PHP's native `password_hash()` with the `PASSWORD_DEFAULT` algorithm:

```php
// Hashing on write (POST /api/users)
$hash = password_hash($password, PASSWORD_DEFAULT);

// Verifying on login (POST /api/auth/login)
if (password_verify($inputPassword, $hash)) {
    // Correct password
}
```

---

## 3. How Bearer Authentication Works

The API uses **stateless Bearer Tokens** to protect write operations (`POST`, `PUT`, `DELETE`), while keeping public reads (`GET`) open for visitors.

### Step 1: User Login
Send your username and password to `/api/auth/login`:

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username": "admin", "password": "password123"}'
```

**Response: `200 OK`**
```json
{
  "message": "Login successful",
  "token": "4f9d023a8bc77e12...",
  "user": "admin"
}
```

### Step 2: Make Authenticated Requests
Include the token in the `Authorization` header:

```bash
curl -X POST http://localhost:8000/api/novinky \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer 4f9d023a8bc77e12..." \
  -d '{
    "Title": "Nová zpráva",
    "Subtitle": "Podtitul",
    "Content": "Obsah..."
  }'
```

If the header is missing or the token is invalid, the API returns **`401 Unauthorized`**:
```json
{
  "error": "unauthorized",
  "message": "Missing Authorization header. Please pass \"Authorization: Bearer <token>\"."
}
```

### Step 3: Logout
Invalidates the current Bearer token:

```bash
curl -X POST http://localhost:8000/api/auth/logout \
  -H "Authorization: Bearer 4f9d023a8bc77e12..."
```

---

## 4. Protected vs Public Endpoints

| Endpoint | Method | Access |
|---|---|---|
| `GET /api/novinky`, `GET /api/zvirata`, `GET /api/attachments/{file}` | `GET` | **Public** (Anyone can view) |
| `POST /api/auth/login` | `POST` | **Public** (Login to get token) |
| `POST /api/auth/logout` | `POST` | **Public / Optional Token** |
| `POST`, `PUT`, `DELETE` on `/api/novinky/*` | `POST/PUT/DELETE` | **Protected (Bearer Token Required)** |
| `POST`, `PUT`, `DELETE` on `/api/zvirata/*` | `POST/PUT/DELETE` | **Protected (Bearer Token Required)** |
| `POST /api/attachments` | `POST` | **Protected (Bearer Token Required)** |
| `/api/users/*` | All methods | **Protected (Bearer Token Required)** |
