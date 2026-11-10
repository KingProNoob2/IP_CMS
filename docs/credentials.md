# Credentials & Security Guide

## 1. Storage Location & Git Ignore

- All user data and credentials are kept in the dedicated `data/` directory:
  - `data/credentials.json` — User credentials store.
  - `data/attachments/` — Uploaded user files and media.
- The root `.gitignore` file ignores `data/` so sensitive user data and uploaded assets are never committed to version control.
- Inside `data/`, a `.gitignore` preserves directory structure in git without committing contents:
  ```gitignore
  *
  !.gitignore
  ```

---

## 2. Password Hashing

Passwords are never stored in plaintext. They are hashed using PHP's native `password_hash()` with the `PASSWORD_DEFAULT` algorithm (Bcrypt / Argon2 depending on PHP runtime).

```php
// Hashing on write
$hash = password_hash($password, PASSWORD_DEFAULT);

// Verifying on login
if (password_verify($inputPassword, $storedHash)) {
    // Authenticated
}
```

---

## 3. Web Server Access Protection

When the web server document root is set to `public/` (e.g. `php -S localhost:8000 -t public`), `data/` sits outside the document root and cannot be downloaded directly via HTTP.

Uploaded attachments in `data/attachments/` are served securely through `GET /api/attachments/{filename}` by `App\Controllers\AttachmentController`, which validates filenames against directory traversal (`basename`) and sets proper MIME headers.
