# Credentials & Security Guide

## 1. Storage Location & Git Ignore

- The credentials store is located at `credentials.json` in the project root.
- The root `.gitignore` file includes `credentials.json` so that real credentials are never committed to version control.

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

When the web server document root is set to `public/` (e.g. `php -S localhost:8000 -t public`), `credentials.json` is outside the document root and cannot be downloaded directly via HTTP.

If deployed on Apache with document root at project root, the provided `.htaccess` denies direct access to JSON configuration files:

```apache
<Files "credentials.json">
    Order allow,deny
    Deny from all
</Files>
```
