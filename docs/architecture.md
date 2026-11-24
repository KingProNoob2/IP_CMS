# Architecture Overview

## Design Principles

- **Zero External Dependencies**: Pure PHP 8.1+ using built-in features (`PDO`, `json_*`, `random_bytes`, `spl_autoload_register`).
- **Separation of Concerns**:
  - `public/index.php` acts as the single Front Controller.
  - `Router` matches HTTP methods and URI regex patterns with path parameters (`{uid}`, `{filename}`).
  - `Controllers` handle HTTP request parsing, status codes, and input validation.
  - `Repositories` encapsulate all database and filesystem persistence queries using prepared statements.
- **Strict Character Encoding**: End-to-end `utf8mb4` with `utf8mb4_unicode_ci` to preserve Czech diacritics.

---

## Directory Structure

```text
IP_CMS/
├── .env.example              # Sample environment configuration
├── data/                     # Dedicated User Data directory (ignored by git)
│   ├── credentials.json      # User credentials store
│   └── attachments/          # Uploaded user files & media
├── CSS/
│   └── style-global.css      # Global styles for frontend
├── database/
│   ├── schema.sql            # Idempotent DDL for app_db and tables
│   └── seed.sql              # Raw SQL seed records
├── docs/                     # Documentation files
│   ├── README.md
│   ├── architecture.md
│   ├── database.md
│   ├── api-reference.md
│   ├── credentials.md
│   └── setup.md
├── public/                   # Public Web Root
│   ├── index.php             # Unified Front Controller & Exception Handler
│   └── .htaccess             # Apache mod_rewrite rule
├── scripts/
│   ├── migrate.php           # Idempotent DB migration script
│   └── seed.php              # Idempotent DB seeder
├── src/                      # Application Source (PSR-4 App\)
│   ├── Autoloader.php        # Zero-config SPL class autoloader
│   ├── Config.php            # Native .env parser & loader
│   ├── Database.php          # PDO MySQL singleton
│   ├── Router.php            # Regex route dispatcher
│   ├── Validator.php         # Input validator
│   ├── Controllers/
│   │   ├── AttachmentController.php
│   │   ├── CredentialsController.php
│   │   ├── NovinkyController.php
│   │   └── ZvirataController.php
│   ├── Repositories/
│   │   ├── CredentialsRepository.php
│   │   ├── NovinkyRepository.php
│   │   └── ZvirataRepository.php
│   └── Utils/
│       └── Uuid.php          # RFC 4122 v4 UUID generator
└── tests/
    └── api.sh                # End-to-end integration tests (bash + curl)
```

---

## Request Flow

```mermaid
flowchart LR
    A[Client Request] --> B[public/index.php]
    B --> C[Central Exception Handler]
    C --> D[Router]
    D --> E[Controller]
    E --> F[Validator]
    E --> G[Repository]
    G --> H[(MySQL Database / data/ Filesystem)]
    E --> I[JSON Response 2xx / 4xx / 5xx]
```
