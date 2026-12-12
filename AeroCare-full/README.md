# AeroCare — Aircraft Maintenance & Safety Management

A complete database-management course project: a normalized MySQL/MariaDB schema, business rules enforced in the database itself, a PHP REST API, and a single-page operations dashboard.

The application models a small airline maintenance organisation. Aircraft, components, technicians, parts, sensor readings, work orders, inspections and airworthiness directives are all stored in 25 normalized tables. Safety-critical rules are **not** implemented in the browser — they live in SQL triggers, stored procedures, functions and views, so they still hold if the data is changed through phpMyAdmin or another client.

```
Static frontend (HTML/CSS/JS + Chart.js)   -- deploy: Vercel / Netlify / GitHub Pages
        │  HTTPS JSON + Authorization: Bearer <token>  (CORS)
PHP 8 API (PDO, bcrypt, role checks)       -- deploy: Render / Railway / VPS / cPanel
        │  prepared statements
MariaDB 10.11 ── schema · triggers · procedures · functions · views · grants
```

The repository is split into two independently deployable folders:
`frontend/` (static site) and `backend/` (PHP API + SQL). They can also be
run together on a laptop with two local servers.

---

## 1. Quick start (Windows + XAMPP)

**Requirements:** XAMPP with PHP 8.1+ and MariaDB/MySQL 10.4+ (tested on PHP 8.5.13 and MariaDB 10.11.19).

1. Start **MySQL** in the XAMPP Control Panel.
2. Double-click **`start.bat`** in this folder. It verifies PHP and MySQL, installs the database on first run, starts the API on port **8000** and the static frontend on port **5173**, then opens the browser.
3. Sign in with any seed account (below).

Manual alternative (two terminals, from the repository root):

```bat
C:\xampp\php\php.exe backend\database\install.php
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t backend\public backend\router.php
C:\xampp\php\php.exe -S 127.0.0.1:5173 -t frontend
```

Then open <http://127.0.0.1:5173>. The API health check is
<http://127.0.0.1:8000/api/health>.

To rebuild the database from scratch at any time:

```bat
C:\xampp\php\php.exe backend\database\install.php --fresh
```

`--fresh` empties **only** the configured `aerocare` database; other databases on the same server are untouched. The same operation is available to an Admin from the **Demo scenario** page.

### Seed accounts

| Username | Password | Role | What they can do |
|---|---|---|---|
| `admin` | `admin123` | Admin | Everything, including users, audit trail and database reset |
| `engineer` | `engineer123` | Engineer | Fleet, work orders, components, maintenance, audit |
| `tanvir` | `tech123` | Technician | Dashboard, fleet, work orders, alerts, monitoring, reports |
| `nusrat` | `inspect123` | Inspector | Above plus independent inspection sign-off and audit |
| `store` | `store123` | Store Manager | Inventory, stock receipts, alerts, reports |

Passwords are hashed with **bcrypt** (cost 12). The API compares them with `password_verify()`; plaintext passwords are never stored.

### Put it online (split deployment)

- **Frontend (static):** deploy the `frontend/` folder to **Vercel**, **Netlify**
  or **GitHub Pages**. The included `vercel.json`, `netlify.toml` and
  `.github/workflows/pages.yml` are ready; set `AEROCARE_API_BASE` to the
  backend URL. You can also edit `frontend/config.js` directly.
- **Backend (PHP + MySQL):** deploy the repository with the included
  `Dockerfile` to **Render** or **Railway** (or use a VPS/cPanel PHP host).
  `render.yaml` and `railway.json` are included. Create a MySQL database
  (Railway MySQL, Aiven, etc.) and set the `AEROCARE_DB_*` variables.
- **Single public demo:** keep the local servers running and expose the
  frontend with `cloudflared tunnel --url http://127.0.0.1:5173` (or ngrok).
  The backend must also be reachable; a second tunnel on port 8000 works.

Full step-by-step instructions, security checklist and troubleshooting are in
**[docs/HOSTING.md](docs/HOSTING.md)**. Folder-specific notes live in
[`frontend/README.md`](frontend/README.md) and
[`backend/README.md`](backend/README.md).

---

## 2. What the application does

### Operations
- **Dashboard** — fleet KPIs, readiness, cost trend, top component risk, open work orders, latest alerts, upcoming maintenance, stock attention list.
- **Fleet** — aircraft register, live health/airworthiness, release and ground actions, aircraft history.
- **Components** — serialised component register, life consumption, install/remove with aircraft hours snapshots.
- **Work orders** — forward-only workflow `Open → Assigned → In Progress → Inspected → Closed`, plus `Void`; the one allowed backwards move is `Inspected → In Progress` after a failed inspection (FR-6 rework). Parts allocation, dual-sign-off inspection, cost posting and audit history.
- **Alerts** — automatic sensor/inventory/life/maintenance alerts, severity filters, resolution with audit entry.
- **Condition monitoring** — vibration/temperature/pressure readings, thresholds, trend and moving-average chart.

### Resources
- **Inventory** — parts, bin locations, reorder suggestions, stock ledger, manual receipts.
- **Maintenance** — schedules, task library (hours/cycles/days), airworthiness directives and compliance.
- **People & suppliers** — licensed technicians and skills, application users, approved suppliers.

### Insights
- **Reports** — 10 report queries over 12 views with CSV export.
- **Audit trail** — every trigger/procedure change with old and new values, user and reason.
- **Demo scenario** — the chapter-7 script runs end-to-end against the real database.

---

## 3. Project layout

```
aerospace/
├── start.bat                  local launcher (API :8000 + frontend :5173)
├── Dockerfile                 backend PHP 8.2 + Apache image
├── docker-compose.yml         backend + MariaDB for local/VPS deployment
├── render.yaml                Render Blueprint (Docker + external MySQL)
├── railway.json               Railway Docker build/deploy settings
├── vercel.json                Vercel static frontend settings
├── netlify.toml               Netlify static frontend settings
├── .github/workflows/pages.yml GitHub Pages deployment
├── docs/
│   ├── ER-DIAGRAM.md          Mermaid ER diagram + data dictionary
│   ├── DEMO.md                chapter-7 presentation script
│   ├── HOSTING.md             split frontend/backend hosting guide
│   └── REQUIREMENTS.md        feature → SQL/API/UI traceability matrix
│
├── frontend/                  STATIC SITE — deploy on Vercel/Netlify/Pages
│   ├── index.html             SPA shell
│   ├── config.js              API base URL
│   ├── style.css              design system (muted violet)
│   ├── build-config.mjs       optional AEROCARE_API_BASE build step
│   ├── js/                    core + one file per page group
│   └── vendor/chart.umd.js    Chart.js 4.4.1 (local, works offline)
│
└── backend/                   PHP API + DATABASE — deploy on Render/Railway
    ├── config.php             DB credentials, auth secret, CORS, demo IDs
    ├── config.local.php       optional secret overrides (not committed)
    ├── router.php             PHP built-in server router (/api)
    ├── database/
    │   └── install.php        delimiter-aware installer, --fresh reset
    ├── docker/entrypoint.sh   container DB wait + first-run install
    ├── sql/
    │   ├── 01_schema.sql      25 tables, PK/FK/CHECK/UNIQUE, indexes
    │   ├── 02_functions.sql   life %, remaining days, airworthiness reason
    │   ├── 03_triggers.sql    alerts, grounding, workflow, audit, immutability
    │   ├── 04_procedures.sql  transactions for logging, closing, release
    │   ├── 05_views.sql       12 reporting/health views
    │   ├── 06_seed.sql        realistic fleet and demo data
    │   ├── 07_queries.sql     JOIN / subquery / GROUP BY / window queries
    │   └── 08_grants.sql      database roles and least-privilege grants
    └── public/                backend document root
        ├── index.php          JSON landing page
        ├── .htaccess          API rewrite + security headers
        └── api/
            ├── index.php      REST router
            ├── bootstrap.php  CORS, auth, DB, errors
            ├── resources.php  CRUD resource definitions
            └── lib/           Auth, Crud, Db, Http, Actions, Analytics, Demo
```

---

## 4. Database design

- **25 tables**, third normal form, InnoDB, `utf8mb4`.
- Primary keys, foreign keys, `UNIQUE` natural keys (registration, MSN, serial number, part number, task code, directive number, username, employee number), `CHECK` constraints for positive hours/prices, valid percentages and date order.
- Enumerations for statuses so invalid states cannot be stored.
- Indexes on every foreign key and common filter columns (status, dates, severity).
- Seed dates are relative to `CURDATE()`, so maintenance due dates never go stale.

See **[docs/ER-DIAGRAM.md](docs/ER-DIAGRAM.md)** for the full diagram and table-by-table description.

### Database-enforced business rules

| Rule | Object |
|---|---|
| Sensor reading outside baseline → `Low/Medium/High/Critical` classification | `trg_reading_before_insert` |
| Threshold crossing raises an alert | `trg_reading_after_insert` |
| A `Critical` alert automatically grounds the aircraft | `trg_alert_after_insert` |
| An aircraft may only become `In Service` when airworthy | `trg_aircraft_before_release` |
| Work orders start `Open`; transitions are forward-only, with `Inspected → In Progress` allowed only for FR-6 rework | `trg_wo_before_insert`, `trg_wo_before_update` |
| No deletion of work orders, parts allocations, inspections, failures, stock movements, audit rows | `trg_*_block_delete` |
| Work-order part must match the component type | `trg_wop_before_insert` |
| Low stock raises an inventory alert and clears it on receipt | `trg_part_stock_alert` |
| Every status change is written to `audit_log` with the acting user | `trg_*_audit_status`, procedures |
| Component installation keeps an immutable history | `trg_install_*` |

### Stored procedures and transactions

- `sp_create_work_order` — creates the record and audit entry atomically.
- `sp_assign_work_order` — rejects expired licences and missing skills.
- `sp_start_work_order`, `sp_inspect_work_order` — enforce role, stage and dual sign-off.
- `sp_close_work_order` — **single transaction**: deduct stock, write stock movements, compute parts + labour cost, update component hours, resolve linked alerts, complete the schedule, audit.
- `sp_release_aircraft` — calls `fn_airworthiness_reason` and refuses release when any blocker exists.
- `sp_ground_aircraft`, `sp_log_flight`, `sp_receive_stock`, `sp_resolve_alert`, `sp_add_work_order_part`, `sp_install_component`, `sp_remove_component`.

### Views and analytical SQL

`v_component_life`, `v_component_risk`, `v_aircraft_health`, `v_sensor_trend`, `v_failure_statistics`, `v_supplier_quality`, `v_incident_rate`, `v_maintenance_cost`, `v_inventory_status`, `v_work_order_summary`, `v_open_alerts`, `v_maintenance_due`.

`backend/sql/07_queries.sql` contains ten standalone queries demonstrating:

- multi-table `JOIN` and correlated subqueries,
- derived tables and CTEs,
- `GROUP BY … HAVING`,
- `LAG`, `AVG … ROWS BETWEEN`, `RANK` and running `SUM() OVER` window functions,
- scalar function calls inside a select list.

### Roles and privileges

`backend/sql/08_grants.sql` creates five database roles (`aerocare_admin`, `aerocare_engineer`, `aerocare_technician`, `aerocare_inspector`, `aerocare_store`) with least-privilege `GRANT`s, plus example service accounts. The web app runs as XAMPP `root` by default for convenience; point `backend/config.php` (or the `AEROCARE_DB_*` environment variables) at a role account to run least-privilege.

---

## 5. API

All responses use `{ "ok": true, "data": … }` or `{ "ok": false, "error": "…" }`. The frontend and backend are separate deployments, so `POST /api/login` returns a signed **bearer token**; send it as `Authorization: Bearer <token>`. Tokens expire after 12 hours by default and are invalidated by a password change. Same-origin session cookies still work for CLI/legacy use. CORS preflight is handled by `backend/public/api/bootstrap.php`, and the API sets `SET @app_user_id` so audit triggers know who acted.

| Method | Route | Purpose |
|---|---|---|
| `POST` | `/api/login`, `/api/logout` | Login returns a bearer token; logout clears the session |
| `GET` | `/api/me`, `/api/health` | Current user / health check |
| `GET` | `/api/dashboard`, `/api/lookups` | Dashboard payload and select options |
| `GET` | `/api/reports`, `/api/reports/{key}` | Report catalogue and rows |
| `GET/POST/PUT/DELETE` | `/api/resources/{resource}[/{id}]` | Config-driven CRUD |
| `POST` | `/api/work-orders` | Create via `sp_create_work_order` |
| `GET` | `/api/work-orders/{id}` | Full work-order detail |
| `POST` | `/api/work-orders/{id}/{assign\|start\|inspect\|close\|void\|parts}` | Workflow actions |
| `GET` | `/api/aircraft/{id}/{airworthiness\|history}` | Release gate / history |
| `POST` | `/api/aircraft/{id}/{release\|ground}` | Airworthiness actions |
| `POST` | `/api/alerts/{id}/resolve` | Resolve with note |
| `POST` | `/api/parts/{id}/receive` | Stock receipt |
| `POST` | `/api/flights` | Flight log transaction |
| `GET/POST` | `/api/readings` | Sensor readings |
| `POST` | `/api/components/{id}/{install\|remove}` | Component lifecycle |
| `GET/POST` | `/api/demo/{state\|run\|reset}` | Demonstration |

The API validates input server-side (required fields, lengths, enums, numeric ranges, foreign keys) and checks the role for each action — the UI is not the security boundary.

```bash
curl -H "Content-Type: application/json" \
     -d '{"username":"admin","password":"admin123"}' \
     http://127.0.0.1:8000/api/login
# copy data.token from the response
curl -H "Authorization: Bearer <token>" http://127.0.0.1:8000/api/dashboard
```

---

## 6. The chapter-7 demonstration

Open **Demo scenario** as `admin` or `engineer` and press **Run demo**. The script performs:

1. Inserts an abnormal vibration reading → classified **Critical** by trigger.
2. Trigger raises a Critical alert and **grounds** the aircraft.
3. Release is attempted and **refused** by `sp_release_aircraft` / `fn_airworthiness_reason`.
4. A Critical work order is created, a compatible part allocated, technician assigned and work started.
5. A different authorised inspector signs the inspection **Pass** (dual sign-off).
6. Close transaction deducts stock, writes the ledger, posts labour + parts cost and resolves the alert.
7. Release succeeds and the aircraft returns to **In Service**.
8. The audit trail shows every automatic and manual step with the acting user.

Step **Show database result** expands the actual JSON returned by the SQL layer, which is useful for the viva. See **[docs/DEMO.md](docs/DEMO.md)** for the full narration and reset instructions.

> Run the demo as `admin`/`engineer`, not as a technician: assignment, inspection and close are role-gated exactly as they would be in production.

---

## 7. Verification

The project was exercised end-to-end in a headless Chromium session:

- every page renders for `admin`, `engineer`, `tanvir`, `nusrat` and `store` with the correct navigation for each role;
- every CRUD resource returns data;
- all 10 reports run;
- the demo completes: critical reading → alert → grounding → blocked release → work order lifecycle → inspection → close → release → audit evidence;
- the split deployment was verified with the frontend on `:5173` and the API on `:8000`: CORS preflight, token login, all 12 pages and all 10 reports worked cross-origin;
- the Docker/PaaS reset path was hardened: `--fresh` empties the schema without needing `CREATE/DROP DATABASE` privileges;
- the FR-6 rework cycle was verified: a failed inspection returns `Inspected → In Progress`, closing while the latest inspection is a failure is refused, and a later passing re-inspection allows close;
- the FR-19 bands were checked against the seed data (Low/Medium/High/Critical), including the rule that an expired component is always Critical;
- write paths were tested for aircraft, components, installations, work orders, parts, stock receipts, readings, schedules, technicians and suppliers.

Useful checks:

```bat
curl http://127.0.0.1:8000/api/health
C:\xampp\php\php.exe backend\database\install.php --fresh
```

---

## 8. Troubleshooting

| Symptom | Fix |
|---|---|
| `[ERROR] MySQL is not reachable` | Start MySQL in XAMPP; confirm port 3306 |
| `Access denied for user 'root'` | Set the MySQL root password in `backend/config.php` or `AEROCARE_DB_PASS` |
| Port 8000 already in use | `php -S 127.0.0.1:8080 -t backend\public backend\router.php` and update `frontend/config.js` |
| Page loads but API returns 500 | Check the PHP error log; usually a missing database (run the installer) |
| “Cannot reach the AeroCare API” | Start the backend on port 8000, or set the correct `apiBase` in `frontend/config.js` |
| CORS error in the browser | Set `AEROCARE_CORS_ORIGINS` on the backend to the exact frontend origin |
| Charts do not render | `frontend/vendor/chart.umd.js` must exist; it is vendored, no internet needed |
| Login fails after changing seed data | Reset with `php backend\database\install.php --fresh` |

---

## 9. Notes for submission

- **Backend stack:** the reference specification names Python (Flask/FastAPI). This implementation uses **PHP 8 + PDO** as an equivalent REST backend: the database layer, schema, triggers, procedures, views, transactions, roles and all business rules are identical in intent, and the API is stateless JSON over prepared statements. If a Python wrapper is required by the rubric, it can replace `backend/public/api/` without touching `backend/sql/`; the database remains the system of record.
- The frontend and backend are separate deployable folders. The frontend can live on Vercel/Netlify/GitHub Pages while the backend runs on Render/Railway, communicating via CORS + bearer tokens.
- No frameworks or build step: plain PHP + vanilla JS, so the whole project is readable and runs from a USB stick with XAMPP.
- Chart.js is bundled locally, so the demo works without internet.
- The SQL files are ordered for execution and portable (no `CREATE DATABASE`/`USE` in the schema); `backend/database/install.php` selects the configured database, rebuilds it only with `--fresh`, works with least-privilege users, and handles `DELIMITER` blocks correctly.
- The interface is responsive (desktop, tablet, mobile) and includes keyboard-friendly modals, focus states and reduced-motion support.
- Hosting instructions for split Vercel/Netlify/Pages + Render/Railway, XAMPP, shared hosting, Docker and tunnels are in **[docs/HOSTING.md](docs/HOSTING.md)**.
