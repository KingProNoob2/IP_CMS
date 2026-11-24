# API Reference

All endpoints return and accept JSON (`Content-Type: application/json; charset=utf-8`).

---

## 1. Authentication

The API uses Bearer tokens to protect modifying operations (`POST`, `PUT`, `DELETE`). Public read operations (`GET`) do not require authentication.

### `POST /api/auth/login`
Log in with username and password to retrieve a Bearer token.
- **Request Body**:
  ```json
  {
    "username": "admin",
    "password": "password123"
  }
  ```
- **Status**: `200 OK` (or `401 Unauthorized`)
- **Response**:
  ```json
  {
    "message": "Login successful",
    "token": "4f9d023a8bc77e12f6...",
    "user": "admin"
  }
  ```

### `POST /api/auth/logout`
Invalidate the current Bearer token.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `200 OK`

---

## 2. Novinky (News)

### `GET /api/novinky` (Public)
List all news entries ordered by `timestamp` descending.
- **Status**: `200 OK`
- **Response**:
  ```json
  [
    {
      "uid": "c1a9c39e-4b62-4f10-9b6d-88b502476d01",
      "title": "Otevření nového pavilonu",
      "subtitle": "Přijďte se podívat na nová zvířata",
      "content": "Dnes jsme slavnostně otevřeli nový pavilon...",
      "prilohy": ["/docs/program.pdf"],
      "timestamp": "2026-11-10 10:00:00"
    }
  ]
  ```

### `GET /api/novinky/{uid}` (Public)
Retrieve single news entry by UUID.
- **Status**: `200 OK` or `404 Not Found`

### `POST /api/novinky` (Requires Bearer Token)
Create a new news entry.
- **Header**: `Authorization: Bearer <token>`
- **Request Body**:
  ```json
  {
    "Title": "Den otevřených dveří",
    "Subtitle": "Vstup zdarma",
    "Content": "Podrobný popis akce...",
    "Přílohy": ["https://example.com/info.pdf"]
  }
  ```
- **Status**: `201 Created`
- **Headers**: `Location: /api/novinky/{uid}`

### `PUT /api/novinky/{uid}` (Requires Bearer Token)
Update an existing news entry.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `200 OK` or `404 Not Found`

### `DELETE /api/novinky/{uid}` (Requires Bearer Token)
Delete a news entry.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `204 No Content` or `404 Not Found`

---

## 3. Zvířata (Animals)

### `GET /api/zvirata` (Public)
List all animal profiles.
- **Query Parameters**:
  - `stav`: filter by status (`available`, `reserved`, `sold`).
  - `sort`: sort column (`price`, `datum_pridani`). Default `datum_pridani`.
  - `order`: order direction (`asc`, `desc`). Default `desc`.
- **Status**: `200 OK`

### `GET /api/zvirata/{uid}` (Public)
Retrieve a single animal by UUID.
- **Status**: `200 OK` or `404 Not Found`

### `POST /api/zvirata` (Requires Bearer Token)
Create a new animal record.
- **Header**: `Authorization: Bearer <token>`
- **Request Body**:
  ```json
  {
    "Name": "Blesk",
    "Content": "Mladý pes plný energie.",
    "Price": 3500.0,
    "Image": "https://images.unsplash.com/photo-1517849845537-4d257902454a",
    "Stav": "available"
  }
  ```
- **Status**: `201 Created`
- **Headers**: `Location: /api/zvirata/{uid}`

### `PUT /api/zvirata/{uid}` (Requires Bearer Token)
Update an animal record.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `200 OK` or `404 Not Found`

### `DELETE /api/zvirata/{uid}` (Requires Bearer Token)
Delete an animal record.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `204 No Content` or `404 Not Found`

---

## 4. Attachments (Uploads & Media)

### `POST /api/attachments` (Requires Bearer Token)
Upload a file (`multipart/form-data` with parameter `file`).
- **Header**: `Authorization: Bearer <token>`
- **Allowed MIME types**: `image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `text/plain`
- **Max file size**: 5 MB
- **Status**: `201 Created`
- **Response**:
  ```json
  {
    "filename": "d3b07384-d113-4089-8d5a-195b0580927c.pdf",
    "original_name": "program.pdf",
    "mime": "application/pdf",
    "size": 1048576,
    "url": "/api/attachments/d3b07384-d113-4089-8d5a-195b0580927c.pdf"
  }
  ```

### `GET /api/attachments/{filename}` (Public)
Download/stream an uploaded attachment.
- **Status**: `200 OK` with binary file stream and appropriate `Content-Type` header (or `404 Not Found`).

---

## 5. Users / Credentials (Requires Bearer Token)

### `GET /api/users`
List all registered usernames.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `200 OK`
- **Response**: `{"users": ["admin", "erik"]}`

### `GET /api/users?user={username}`
Check if a specific user exists.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `200 OK` or `404 Not Found`

### `POST /api/users`
Register / create a user with a hashed password.
- **Header**: `Authorization: Bearer <token>`
- **Request Body**:
  ```json
  {
    "username": "erik",
    "password": "secretPassword123"
  }
  ```
- **Status**: `201 Created` or `409 Conflict`

### `PUT /api/users/{username}`
Change password for an existing user.
- **Header**: `Authorization: Bearer <token>`
- **Request Body**:
  ```json
  {
    "password": "newSecurePassword456"
  }
  ```
- **Status**: `200 OK` or `404 Not Found`

### `DELETE /api/users/{username}`
Delete a user.
- **Header**: `Authorization: Bearer <token>`
- **Status**: `200 OK` or `404 Not Found`
