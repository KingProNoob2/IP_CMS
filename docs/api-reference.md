# API Reference

All endpoints return and accept JSON (`Content-Type: application/json; charset=utf-8`).

---

## 1. Novinky (News)

### `GET /api/novinky`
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

### `GET /api/novinky/{uid}`
Retrieve single news entry by UUID.
- **Status**: `200 OK` or `404 Not Found`

### `POST /api/novinky`
Create a new news entry.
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

### `PUT /api/novinky/{uid}`
Update an existing news entry.
- **Status**: `200 OK` or `404 Not Found`

### `DELETE /api/novinky/{uid}`
Delete a news entry.
- **Status**: `204 No Content` or `404 Not Found`

---

## 2. Zvířata (Animals)

### `GET /api/zvirata`
List all animal profiles.
- **Query Parameters**:
  - `stav`: filter by status (`available`, `reserved`, `sold`).
  - `sort`: sort column (`price`, `datum_pridani`). Default `datum_pridani`.
  - `order`: order direction (`asc`, `desc`). Default `desc`.
- **Status**: `200 OK`

### `GET /api/zvirata/{uid}`
Retrieve a single animal by UUID.
- **Status**: `200 OK` or `404 Not Found`

### `POST /api/zvirata`
Create a new animal record.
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

### `PUT /api/zvirata/{uid}`
Update an animal record.
- **Status**: `200 OK` or `404 Not Found`

### `DELETE /api/zvirata/{uid}`
Delete an animal record.
- **Status**: `204 No Content` or `404 Not Found`

---

## 3. Users / Credentials

### `GET /api/users`
List all registered usernames.
- **Status**: `200 OK`
- **Response**: `{"users": ["admin", "erik"]}`

### `GET /api/users?user={username}`
Check if a specific user exists.
- **Status**: `200 OK` or `404 Not Found`

### `POST /api/users`
Register / create a user with a hashed password.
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
- **Request Body**:
  ```json
  {
    "password": "newSecurePassword456"
  }
  ```
- **Status**: `200 OK` or `404 Not Found`

### `DELETE /api/users/{username}`
Delete a user.
- **Status**: `200 OK` or `404 Not Found`
