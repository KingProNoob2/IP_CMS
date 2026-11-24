# Architecture

IP_CMS is a RESTful backend built on **Laravel 13** with **Laravel Sanctum** for stateless Bearer token authentication, **Eloquent ORM** for MySQL persistence, and **Laravel Storage** for private attachment files.

## Directory Layout

```text
IP_CMS/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AttachmentController.php   # Upload & download private attachments
│   │   │   ├── AuthController.php         # Sanctum login & logout
│   │   │   ├── NovinkyController.php      # CRUD for news articles
│   │   │   ├── UserController.php         # User account management
│   │   │   └── ZvirataController.php      # CRUD + filtering/sorting for animals
│   │   ├── Middleware/
│   │   │   ├── EnsureValidJson.php        # Rejects malformed/non-object JSON with 400
│   │   │   └── UnescapedUnicodeJson.php   # Preserves UTF-8 Czech diacritics in JSON
│   │   ├── Requests/                      # Laravel FormRequest validators
│   │   │   ├── LoginRequest.php
│   │   │   ├── StoreNovinkaRequest.php
│   │   │   ├── UpdateNovinkaRequest.php
│   │   │   ├── StoreZvireRequest.php
│   │   │   ├── UpdateZvireRequest.php
│   │   │   ├── StoreUserRequest.php
│   │   │   ├── UpdateUserRequest.php
│   │   │   └── UploadAttachmentRequest.php
│   │   └── Resources/                     # JSON response transformers (unwrapped)
│   │       ├── NovinkaResource.php
│   │       └── ZvireResource.php
│   ├── Models/
│   │   ├── Novinka.php                    # Table: novinky (UUID v4 primary key)
│   │   ├── User.php                       # Table: users (Sanctum HasApiTokens)
│   │   └── Zvire.php                      # Table: zvirata (UUID v4 + query scopes)
│   └── Providers/
│       └── AppServiceProvider.php         # Calls JsonResource::withoutWrapping()
├── bootstrap/
│   └── app.php                            # Middleware registration & API JSON exception handlers
├── config/                                # Laravel & Sanctum configuration
├── CSS/
│   └── universalni-globalni.css           # Shared frontend stylesheet
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/                        # users, personal_access_tokens, novinky, zvirata
│   └── seeders/                           # DatabaseSeeder, UserSeeder, NovinkySeeder, ZvirataSeeder
├── public/
│   └── index.php                          # Single Laravel front controller
├── routes/
│   └── api.php                            # All /api/* routes (public + auth:sanctum)
├── storage/
│   └── app/private/attachments/           # Uploaded files (outside public/)
└── tests/
    ├── Feature/                           # PHPUnit feature tests (SQLite :memory:)
    └── api.sh                             # Live cURL integration test script
```

## Request Lifecycle

1. **Entry Point (`public/index.php`)**: Boots Laravel and passes the incoming HTTP request through the middleware pipeline configured in `bootstrap/app.php`.
2. **API Middleware**:
   - `EnsureValidJson` (prepended to `api`): Parses JSON bodies on `POST`/`PUT`/`PATCH` requests and returns HTTP `400` if JSON is malformed or is a scalar/non-empty list rather than a JSON object.
   - `TrimStrings`: Trims whitespace from string inputs automatically while leaving `password` untouched.
   - `auth:sanctum`: Validates `Authorization: Bearer <token>` on all protected routes.
   - `throttle:10,1`: Rate-limits `POST /api/auth/login` to 10 attempts per minute.
3. **Routing & Model Binding (`routes/api.php`)**:
   - Matches routes under `/api/*`.
   - Automatically resolves `{novinka}` (`uid`), `{zvire}` (`uid`), and `{user}` (`username`) via Laravel Route Model Binding, returning JSON `404` if not found.
4. **Validation (`app/Http/Requests/*`)**:
   - Each write endpoint uses a dedicated `FormRequest` class.
   - Validation failures are caught in `bootstrap/app.php` and rendered as HTTP `422` with `{"error": "validation_failed", "details": {...}}`.
5. **Controllers & Eloquent Models**:
   - Controllers remain thin and delegate persistence to `Novinka`, `Zvire`, and `User` models using parameterized prepared statements.
   - `NovinkaResource` and `ZvireResource` serialize output cleanly without a `data` wrapper (`JsonResource::withoutWrapping()`).
6. **Response Post-Processing**:
   - `UnescapedUnicodeJson` (appended to `api`) applies `JSON_UNESCAPED_UNICODE` to every `JsonResponse` so Czech characters (`ěščřžýáíéůú`) remain readable UTF-8 instead of `\uXXXX` escapes.
7. **Unified Exception Rendering (`bootstrap/app.php`)**:
   - All exceptions under `/api/*` are converted into consistent JSON error payloads (`401`, `404`, `405`, `422`, `429`, `500`), hiding stack traces whenever `APP_DEBUG=false`.
