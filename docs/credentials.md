# Authentication & Security

IP_CMS uses standard **Laravel 13** and **Laravel Sanctum** security mechanisms rather than custom cryptography or flat-file credential storage.

## 1. Password Hashing

- Passwords are stored in the MySQL `users` table using bcrypt (cost factor controlled by `BCRYPT_ROUNDS` in `.env`, default `12`).
- The `App\Models\User` model applies Laravel's built-in `'password' => 'hashed'` cast, so assigning a plaintext password on create or update automatically hashes it before saving.
- The `#[Hidden(['password', 'remember_token'])]` attribute ensures password hashes are never serialized in JSON responses.
- During login (`AuthController::login`), passwords are verified with `Hash::check()` (constant-time verification). When a requested username does not exist, a check is still performed against a dummy bcrypt hash to avoid timing-based username enumeration.
- Laravel's `TrimStrings` middleware automatically skips `password`, so leading/trailing spaces in passwords are preserved exactly as entered.

## 2. Stateless Bearer Tokens (Laravel Sanctum)

- Logging in via `POST /api/auth/login` calls `$user->createToken('api-token')->plainTextToken`.
- Sanctum stores only the **SHA-256 hash** of the token in `personal_access_tokens`; the plaintext token is returned once in the login response.
- Protected routes are grouped behind Laravel's `auth:sanctum` middleware in `routes/api.php`.
- **Token Revocation**:
  - `POST /api/auth/logout` deletes the current access token (`$request->user()->currentAccessToken()->delete()`).
  - `DELETE /api/users/{user}` deletes all of the user's Sanctum tokens (`$user->tokens()->delete()`) before deleting the user record, immediately cutting off any active sessions.

## 3. Brute-Force Rate Limiting

- `POST /api/auth/login` is protected by `throttle:10,1` (10 requests per minute per client IP).
- Exceeding the limit returns HTTP `429` with `{"error": "too_many_requests", "message": "Too many requests. Please try again later."}`.

## 4. SQL Injection Protection

- All database queries use Eloquent ORM and parameterized prepared statements.
- Keyword searches (`GET /api/zvirata?search=...`) escape SQL `LIKE` wildcards (`%`, `_`, `\`) and bind values via prepared parameters in `ScrapedAnimal::scopeSearch`.

## 5. Scraper Security (SSRF, XXE & Image Validation)

- **Hardcoded Source & Host Allow-List (SSRF Prevention)**: `AnimalScraperService` only ever sends HTTP requests to `https://www.frydekmistek.cz`. Clients cannot supply an arbitrary URL to scrape, and any link or `<img>` URL pointing to another host or non-HTTPS scheme is skipped.
- **Safe HTML Parsing**: `DOMDocument::loadHTML` runs with `LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING` so external entities and network lookups are disabled.
- **Request Timeouts & Page Caps**: All outbound HTTP requests enforce a 5-second connect timeout and 15-second total timeout, pagination is bounded (max 25 pages via API, safety ceiling 50 pages in CLI), and visited listing URLs are tracked to prevent infinite pagination loops.
- **Downloaded Image Validation**: Scraped pictures are verified via `finfo` byte inspection (`image/jpeg`, `image/png`, `image/webp`), capped at 10 MB, and saved with deterministic SHA-256 filenames (`scraped-<hash>.<ext>`) outside `public/`.

## 6. File Upload & Download Security

- **Real MIME inspection**: `UploadAttachmentRequest` uses Laravel's `mimetypes:` rule, which inspects file content rather than trusting the client-provided filename extension.
- **Size limit**: Manual uploads are capped at 5 MB (`max:5120` KB).
- **Private storage**: All uploaded and scraped files live on Laravel's `local` disk (`storage/app/private/attachments/`), completely outside `public/`.
- **Path traversal protection**: `GET /api/attachments/{filename}` restricts `{filename}` via route regex `[A-Za-z0-9._-]+` and sanitizes with `basename()`.
- **Safe delivery headers**: Responses always send `X-Content-Type-Options: nosniff`, and `text/plain` attachments force `Content-Disposition: attachment`.

## 7. Production Hardening

- Set `APP_ENV=production` and `APP_DEBUG=false` in `.env` so `bootstrap/app.php` never exposes exception classes, file paths, or stack traces on HTTP `500` responses.
- Serve the application over **HTTPS** in production so Bearer tokens and credentials are encrypted in transit.
- Change the default seeded admin password immediately after initial setup (`PUT /api/users/admin`) or set `ADMIN_DEFAULT_PASSWORD` in `.env` before running `php artisan db:seed`.
