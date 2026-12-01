# Authentication & Security

IP_CMS uses standard **Laravel 13** and **Laravel Sanctum** security mechanisms rather than custom cryptography, hardcoded credentials, or flat-file credential storage.

## 1. First-Run Setup Lock (`SetupController` + `SetupRequest`)

- No default username or password is ever hardcoded in code or seeders.
- When `users` is empty, `GET /api/setup/status` returns `{"needs_setup": true}` and the Vue router automatically redirects visitors to `/setup`.
- `POST /api/setup` is rate-limited (`throttle:10,1`), validates username format and password confirmation (`min:8`, `max:128`, `confirmed`), and runs inside a database transaction with `lockForUpdate()` so concurrent requests cannot create duplicate initial accounts.
- As soon as one user exists, `SetupRequest::authorize()` denies all further `POST /api/setup` requests with HTTP `403` (`{"error": "setup_completed"}`).
- `DELETE /api/users/{user}` rejects both self-deletion and deleting the final remaining user (`409 Conflict`), ensuring an authenticated user cannot accidentally or maliciously reopen the unauthenticated setup wizard.

## 2. Password Hashing & Policy

- Passwords require `8`–`128` characters (capping length prevents bcrypt CPU DoS on oversized payloads) and are stored using bcrypt (cost factor controlled by `BCRYPT_ROUNDS` in `.env`, default `12`).
- The `App\Models\User` model applies Laravel's built-in `'password' => 'hashed'` cast, and `#[Hidden(['password', 'remember_token'])]` prevents password hashes from ever being serialized in JSON responses.
- During login (`AuthController::login`), passwords are verified with `Hash::check()` (constant-time verification). When a requested username does not exist, a check is still performed against a dummy bcrypt hash to avoid timing-based username enumeration.
- Laravel's `TrimStrings` middleware skips `password` and `password_confirmation`, so leading/trailing spaces in passwords are preserved exactly as entered.

## 3. Stateless Bearer Tokens (Laravel Sanctum)

- Completing first-run setup (`POST /api/setup`) or logging in (`POST /api/auth/login`) issues a personal access token whose **SHA-256 hash** is stored in `personal_access_tokens`.
- **Token Expiration**: `config/sanctum.php` enforces token expiration (`SANCTUM_EXPIRATION`, default `480` minutes / 8 hours).
- **Token Revocation**:
  - `POST /api/auth/logout` deletes the current access token.
  - `PUT /api/users/{user}` (password update) revokes all existing tokens for the target user (preserving only the caller's active token when updating their own password).
  - `DELETE /api/users/{user}` deletes all of the user's Sanctum tokens before deleting the user record.

## 4. Rate Limiting

- `POST /api/auth/login` uses the `login` limiter (`10/min` per `username + IP` and `20/min` per IP).
- `POST /api/setup` is limited to `10/min` per IP.
- `POST /api/zvirata/scrape` is limited to `5/min` per user/IP (`scrape` limiter).
- `POST /api/attachments` is limited to `30/min` per user/IP (`uploads` limiter).
- Exceeding any limit returns HTTP `429` with `{"error": "too_many_requests", "message": "Too many requests. Please try again later."}`.

## 5. Input Validation, XSS & SQL Injection Protection

- All database queries use Eloquent ORM and parameterized prepared statements; list endpoints cap results at `200` records.
- Keyword searches (`GET /api/zvirata?search=...`) escape SQL `LIKE` wildcards (`%`, `_`, `\`) and bind values via prepared parameters in `ScrapedAnimal::scopeSearch`.
- Article attachment URLs (`Přílohy.*`) are validated server-side by `App\Rules\SafeAttachmentUrl`, allowing only `https://`, `http://`, or `/api/attachments/[A-Za-z0-9._-]+` (blocking `javascript:`, `data:`, and protocol-relative `//` URLs).

## 6. Scraper Security (SSRF, Redirects, XXE & Size Caps)

- **Strict Host, Scheme & Port Allow-List**: `AnimalScraperService::isAllowedUrl()` allows only `https://www.frydekmistek.cz` on standard port `443` with no embedded credentials (`user`/`pass`), and rejects protocol-relative `//` URLs.
- **No Redirect Following**: Outbound HTTP calls use `->withoutRedirecting()` so upstream `301`/`302` responses cannot redirect the scraper to internal or third-party hosts.
- **Safe HTML Parsing**: `DOMDocument::loadHTML` runs with `LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING`.
- **Timeouts & Size Caps**: Outbound requests enforce 5-second connect / 15-second total timeouts, cap HTML bodies at 5 MB and images at 10 MB (checking `Content-Length` and payload size), and bound pagination.
- **Downloaded Image Validation**: Scraped pictures are verified via `finfo` byte inspection (`image/jpeg`, `image/png`, `image/webp`) and saved outside `public/` as `scraped-<sha256>.<ext>`.

## 7. File Upload & Download Security

- **Real MIME inspection**: `UploadAttachmentRequest` uses Laravel's `mimetypes:` rule (`image/jpeg`, `image/png`, `image/webp`, `application/pdf`, `text/plain`), max 5 MB (`5120` KB).
- **Private storage & path traversal protection**: Files live in `storage/app/private/attachments/`; `GET /api/attachments/{filename}` restricts `{filename}` via regex `[A-Za-z0-9._-]+` and `basename()`.
- **Safe delivery headers**: Responses always send `X-Content-Type-Options: nosniff` and `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; sandbox`. Only safe raster images (`jpeg`, `png`, `webp`) are served `inline`; `application/pdf` and `text/plain` force `Content-Disposition: attachment`.

## 8. CORS, Host Validation & Security Headers

- **Scoped CORS (`config/cors.php`)**: Cross-origin access (`Access-Control-Allow-Origin: *`) is granted **only** to public read-only endpoints (`GET`/`HEAD`/`OPTIONS` on `/api/zvirata*`, `/api/novinky*`, and `/api/attachments/*`). Auth, setup, and write routes are not exposed cross-origin.
- **Trusted Hosts**: `bootstrap/app.php` enables `trustHosts()` and `ScrapedAnimalResource` validates the request host against `APP_URL` and `TRUSTED_HOSTS` so spoofed `Host` headers cannot inject untrusted domains into absolute image URLs.
- **Global Security Headers (`SecurityHeaders` middleware)**: Sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Strict-Transport-Security` over HTTPS, and `Content-Security-Policy` on HTML views.
