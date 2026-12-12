# AeroCare backend

PHP 8 + PDO REST API and the MariaDB/MySQL schema. The database is the system
of record: triggers, procedures, functions, views and grants enforce the
business rules even when the front end is not involved.

```
backend/
├── config.php              DB, auth, CORS and demo configuration
├── config.local.php        optional local overrides (create this, do not commit)
├── router.php              PHP built-in server router for /api
├── database/install.php    delimiter-aware installer / --fresh reset
├── docker/entrypoint.sh    container DB wait + first-run install
├── sql/                    01 schema … 08 grants
└── public/                 document root
    ├── index.php           JSON landing page
    ├── .htaccess           API rewrite + security headers
    └── api/                REST front controller and lib/
```

## Run locally

From the repository root:

```bat
C:\xampp\php\php.exe backend\database\install.php
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t backend\public backend\router.php
```

Health check: <http://127.0.0.1:8000/api/health>

The frontend is a separate static site. See `../frontend/README.md`.

## Configuration

Environment variables (all optional):

| Variable | Default | Purpose |
|---|---|---|
| `AEROCARE_DB_HOST` | `127.0.0.1` | MySQL/MariaDB host |
| `AEROCARE_DB_PORT` | `3306` | Database port |
| `AEROCARE_DB_NAME` | `aerocare` | Database name |
| `AEROCARE_DB_USER` | `root` | Database user |
| `AEROCARE_DB_PASS` | empty | Database password |
| `AEROCARE_AUTH_SECRET` | dev value | **Set a long random value in production** |
| `AEROCARE_TOKEN_TTL` | `43200` | Bearer-token lifetime in seconds |
| `AEROCARE_CORS_ORIGINS` | `*` | Comma-separated frontend origins |
| `AEROCARE_COOKIE_SAMESITE` | `Lax` | Session cookie policy |
| `AEROCARE_TIMEZONE` | `Asia/Dhaka` | PHP/display timezone |

Railway's `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER` and
`MYSQLPASSWORD` variables are accepted as fallbacks.

You can also create `backend/config.local.php` returning a partial array:

```php
<?php
return [
    'db' => ['host' => '...', 'name' => '...', 'user' => '...', 'pass' => '...'],
    'auth' => ['secret' => '...'],
    'cors' => ['origins' => ['https://your-frontend.vercel.app']],
];
```

## Authentication for a split deployment

`POST /api/login` returns a signed bearer token alongside the user object.
Send it on every request:

```
Authorization: Bearer <token>
```

Tokens are HMAC-signed, expire after `AEROCARE_TOKEN_TTL`, and are invalidated
by a password change. Session cookies still work for same-origin/CLI use.
CORS preflight (`OPTIONS`) is answered by `public/api/bootstrap.php`.

## Database reset

```bat
C:\xampp\php\php.exe backend\database\install.php --fresh
```

The installer empties only the configured database. It no longer requires
`DROP DATABASE`/`CREATE DATABASE` privileges, so the same reset works for a
least-privilege application user inside Docker/Render/Railway.

## Containers and PaaS

From the repository root:

```bash
docker compose up --build
```

The API is then at <http://localhost:8080/api/health>. `Dockerfile`,
`render.yaml` and `railway.json` at the repository root deploy this folder
while keeping the frontend separate. See `../docs/HOSTING.md`.
