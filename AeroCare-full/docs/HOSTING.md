# Hosting AeroCare

AeroCare is deliberately split into two independently deployable halves:

```
frontend/   static HTML + CSS + JS + Chart.js
            → Vercel · Netlify · GitHub Pages · Cloudflare Pages · cPanel
backend/    PHP 8 REST API + MariaDB schema
            → Render · Railway · Docker VPS · cPanel subdomain
```

They talk over HTTPS JSON. `POST /api/login` returns a signed bearer token and
the backend replies with CORS headers, so the two halves can live on completely
different domains.

```
Browser
  │  static files from Vercel / Netlify / GitHub Pages
  │  fetch(apiBase + "/dashboard") + Authorization: Bearer <token>
  ▼
PHP 8 API on Render / Railway / VPS
  │  prepared statements
  ▼
MariaDB 10.11  —  tables · triggers · procedures · functions · views · grants
```

> **Security rule:** only `backend/public/` may be exposed by the web server.
> `backend/config.php`, `backend/sql/` and every `.md`/`.sql` file must stay
> outside the document root. The included `.htaccess` files enforce this when
> Apache rewrites are available, but the document root is the real boundary.

---

## 1. Local development (Windows + XAMPP)

1. Start **MySQL** in the XAMPP Control Panel.
2. Double-click `start.bat` in the repository root. It checks PHP/MySQL,
   installs the database on first run, starts the API on **:8000** and the
   static frontend on **:5173**, then opens the browser.
3. Open <http://127.0.0.1:5173> and sign in with `admin / admin123`.

Manual equivalent (two terminals, repository root):

```bat
C:\xampp\php\php.exe backend\database\install.php --fresh
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t backend\public backend\router.php
C:\xampp\php\php.exe -S 127.0.0.1:5173 -t frontend
```

Health check: <http://127.0.0.1:8000/api/health>.
`frontend/config.js` defaults to `http://127.0.0.1:8000/api`, so no edit is
needed locally.

---

## 2. Deploy the frontend (static)

The frontend has **no build step**. `build-config.mjs` is optional: it only
rewrites `frontend/config.js` when `AEROCARE_API_BASE` is set. Hash routing
(`#/dashboard`) means no SPA rewrite rules are required anywhere.

### 2.1 Vercel

1. Push the repository to GitHub and import it in Vercel.
2. Framework preset: **Other**. The root `vercel.json` already sets
   `outputDirectory: "frontend"` and runs `node frontend/build-config.mjs`.
3. Project → **Settings → Environment Variables**:
   `AEROCARE_API_BASE = https://your-backend.onrender.com/api`
4. Deploy. Every later push to the connected branch redeploys.

Without the env var the committed `frontend/config.js` is used, which points at
`http://127.0.0.1:8000/api`. Add the variable before going live.

### 2.2 Netlify

1. Import the repository in Netlify.
2. `netlify.toml` sets `base = "frontend"`, publishes `.` and runs
   `node build-config.mjs`.
3. **Site settings → Environment variables**:
   `AEROCARE_API_BASE = https://your-backend.onrender.com/api`
4. Deploy.

### 2.3 GitHub Pages

1. Push to GitHub.
2. **Settings → Pages → Build and deployment → Source: GitHub Actions**.
3. **Settings → Secrets and variables → Actions → Variables → New variable**:
   `AEROCARE_API_BASE = https://your-backend.onrender.com/api`
4. Push to `main` (or run *Deploy frontend to GitHub Pages* manually).

`.github/workflows/pages.yml` publishes `frontend/` as the artifact, and
`frontend/.nojekyll` keeps underscore-prefixed files. Project sites work from a
sub-path such as `https://user.github.io/aerospace/` because asset URLs are
relative and routing is in the hash.

### 2.4 Cloudflare Pages / cPanel / any static host

- **Cloudflare Pages:** build command `node build-config.mjs`, output
  directory `frontend`, env var `AEROCARE_API_BASE`.
- **cPanel:** upload the **contents** of `frontend/` into `public_html` (or a
  subfolder) and edit `config.js` with the backend URL.
- **One-off override:** open the deployed site once as
  `https://site.example/?api=https://api.example/api`. The override is stored
  in that browser's `localStorage`; `?api=reset` clears it.

---

## 3. Deploy the backend (PHP + MariaDB)

The backend needs PHP 8.1+ with PDO MySQL and a reachable MySQL/MariaDB
database. The repository root `Dockerfile` builds it from `backend/`.

### 3.1 Render (Blueprint)

`render.yaml` is a ready-made Blueprint.

1. Push the repository to GitHub.
2. Render Dashboard → **New → Blueprint** → select the repository.
3. Render has **no managed MySQL**, so create a MySQL database elsewhere first:
   Railway MySQL, Aiven, Clever Cloud, or a VPS. Note host, port, database,
   user and password.
4. Fill the four/five `sync: false` variables when Render asks:
   `AEROCARE_DB_HOST`, `AEROCARE_DB_PORT`, `AEROCARE_DB_NAME`,
   `AEROCARE_DB_USER`, `AEROCARE_DB_PASS`.
   `AEROCARE_AUTH_SECRET` is generated automatically.
5. Set `AEROCARE_CORS_ORIGINS` to the exact frontend origin, e.g.
   `https://aerocare.vercel.app` (comma-separate several).
6. Deploy. Render uses `/api/health` as the health check.

On first boot `backend/docker/entrypoint.sh` waits for MySQL and runs
`backend/database/install.php`, which creates the schema, seed data, views,
routines and triggers inside the configured database.

> Free Render services sleep after inactivity, so the first request can take
> ~30–60 s. The frontend shows “Cannot reach the AeroCare API” during that time.

### 3.2 Railway

1. New Project → **Deploy from GitHub** → select the repository. Railway picks
   up `railway.json` (`Dockerfile`, health check `/api/health`).
2. Add **MySQL** (New → Database → MySQL).
3. Reference the plugin variables. `backend/config.php` accepts either
   `AEROCARE_*` or Railway's native names:

   | AeroCare variable | Railway fallback |
   |---|---|
   | `AEROCARE_DB_HOST` | `MYSQLHOST` |
   | `AEROCARE_DB_PORT` | `MYSQLPORT` |
   | `AEROCARE_DB_NAME` | `MYSQLDATABASE` |
   | `AEROCARE_DB_USER` | `MYSQLUSER` |
   | `AEROCARE_DB_PASS` | `MYSQLPASSWORD` |

4. Add `AEROCARE_AUTH_SECRET` (long random string) and
   `AEROCARE_CORS_ORIGINS` (frontend origin).
5. Generate a public domain under **Settings → Networking** and point
   `AEROCARE_API_BASE` at `https://<domain>/api`.

### 3.3 Docker on a VPS / home server

From the repository root:

```bash
docker compose up --build
```

- API + installer: <http://localhost:8080/api/health>
- MariaDB 10.11 with a persistent `aerocare_db` volume
- Defaults: database/user `aerocare`, root password `rootpass` (change them in
  `docker-compose.yml` or via environment variables)
- First boot installs the schema; later boots keep the data.

Rebuild from scratch:

```bash
docker compose down -v && docker compose up --build
```

Serve `frontend/` with any static server (or put it behind the same reverse
proxy) and set `apiBase` to the public API URL.

### 3.4 cPanel subdomain

1. Create a subdomain such as `api.example.com` and point its **document root**
   at `backend/public`.
2. Upload the `backend/` folder (or the whole repo, then set the doc root).
3. Create a MySQL database/user in the panel and import, in order,
   `backend/sql/01_schema.sql` … `07_queries.sql` via phpMyAdmin. Select the
   database first — the scripts contain no `CREATE DATABASE`/`USE`.
4. `08_grants.sql` is optional and needs `CREATE USER`/`GRANT`.
5. Put the credentials in `backend/config.local.php` (or env vars):

   ```php
   <?php
   return [
       'db' => [
           'host' => 'localhost',
           'name' => 'cpuser_aerocare',
           'user' => 'cpuser_aerocare',
           'pass' => 'your-password',
       ],
       'auth' => ['secret' => 'a-long-random-string'],
       'cors' => ['origins' => ['https://example.com']],
   ];
   ```

6. `backend/database/install.php` is the one-command equivalent when PHP CLI is
   available. It only empties the configured database with `--fresh` and never
   touches other databases.

---

## 4. Connect the two halves

1. Deploy the backend first and confirm `https://api.example.com/api/health`
   returns `{"ok":true,...}`.
2. Set `AEROCARE_API_BASE` on the frontend host to
   `https://api.example.com/api` (or edit `frontend/config.js`).
3. Set `AEROCARE_CORS_ORIGINS` on the backend to the exact frontend origin(s):
   `https://aerocare.vercel.app,https://user.github.io`.
   `*` works for testing but should not be used with credentials in production.
4. Set a long random `AEROCARE_AUTH_SECRET`. Changing it invalidates every
   issued token; users simply sign in again.
5. Store no database secrets in the frontend. It only knows the API URL.

Checklist after wiring:

- [ ] `GET /api/health` works from a browser.
- [ ] Login returns `data.token`; the dashboard loads with
      `Authorization: Bearer <token>`.
- [ ] Browser devtools show no CORS errors.
- [ ] An intentional wrong password returns `401` and the UI shows the message.
- [ ] `OPTIONS /api/login` returns `204` with `Access-Control-Allow-*` headers.

---

## 5. Instant public demo (no host migration)

Run both local servers, then expose both with tunnels:

```bat
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t backend\public backend\router.php
C:\xampp\php\php.exe -S 127.0.0.1:5173 -t frontend
```

```bash
cloudflared tunnel --url http://127.0.0.1:8000   # API
cloudflared tunnel --url http://127.0.0.1:5173   # frontend
```

Open the frontend tunnel URL once with `?api=<API tunnel URL>/api`, or set
`AEROCARE_API_BASE` before starting if you prefer. Add the frontend tunnel
origin to `AEROCARE_CORS_ORIGINS`, or keep `*` for a short-lived demo.

`ngrok http 8000` / `ngrok http 5173` works the same way. Tunnels change URL
each run unless you have a reserved domain.

---

## 6. Production checklist

- [ ] Backend document root is `backend/public`; `/config.php`,
      `/sql/*.sql` and `/docs/*` return 403/404.
- [ ] Frontend document root contains only `frontend/` files.
- [ ] Database credentials come from env vars or `backend/config.local.php`,
      never from committed files.
- [ ] `AEROCARE_AUTH_SECRET` is long, random and unique per environment.
- [ ] `AEROCARE_CORS_ORIGINS` lists only real frontend origins.
- [ ] HTTPS on both halves (bearer tokens travel in a header).
- [ ] Default seed passwords changed (`admin/admin123`, etc.).
- [ ] `08_grants.sql` applied and the app connects through a least-privilege
      `ac_*` account instead of root.
- [ ] Backups scheduled (`mysqldump`) before any demo reset.
- [ ] `display_errors=0`; errors go to the server log.
- [ ] `AEROCARE_TOKEN_TTL` matches your session policy (default 12 h).

---

## 7. Troubleshooting

| Symptom | Fix |
|---|---|
| `SQLSTATE[HY000] [1045] Access denied` | Wrong host/user/password in env vars or `backend/config.local.php`. |
| `SQLSTATE[HY000] [2002] Connection refused` | Database host/port wrong, or the database is still starting. Check the provider's connection string. |
| Browser: “Cannot reach the AeroCare API” | Backend asleep/crashed, or `apiBase` points at the wrong URL. Open `/api/health` directly. |
| CORS error in the console | Set `AEROCARE_CORS_ORIGINS` to the exact origin (`scheme://host[:port]`, no trailing slash). |
| `401 Unauthorized` right after login | Token expired, `AEROCARE_AUTH_SECRET` changed, or the password changed. Sign in again. |
| API 404 on Apache/cPanel | `mod_rewrite` disabled or `backend/public/.htaccess` missing; the doc root must be `backend/public`. |
| Pages unstyled / JS 404 | Upload all of `frontend/` (`style.css`, `js/`, `vendor/`, `config.js`). |
| Charts blank | `frontend/vendor/chart.umd.js` was not uploaded; it is vendored and needs no CDN. |
| First Render/Railway request times out | Free instances cold-start; retry after ~60 s. |
| `CREATE DATABASE` denied during install | Import the SQL files via phpMyAdmin instead; shared users cannot create databases. |
| Demo reset says `exec()` disabled | Reset via phpMyAdmin, Docker or XAMPP where `exec` is allowed. |
| Docker build fails on Windows line endings | `backend/docker/entrypoint.sh` is normalised in the Dockerfile; rebuild with `--no-cache`. |
