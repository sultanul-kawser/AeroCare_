# AeroCare frontend

Plain HTML, CSS and JavaScript. No build step is required; Chart.js is
vendored, so the site works offline. Deploy this folder by itself to Vercel,
Netlify, GitHub Pages, Cloudflare Pages or any static web server.

```
frontend/
├── index.html          SPA shell
├── config.js           API base URL (edit after deploying the backend)
├── style.css           muted violet design system
├── build-config.mjs    optional build step for AEROCARE_API_BASE
├── js/                 core + one file per page group
└── vendor/chart.umd.js Chart.js 4.4.1
```

## Point it at the backend

Edit **`config.js`**:

```js
window.AEROCARE_CONFIG = {
  apiBase: 'https://aerocare-api.onrender.com/api',
};
```

Or open the deployed site once with an override; it is stored in
`localStorage` for that browser:

```
https://your-frontend.example/?api=https://your-api.example/api
```

Local default: `http://127.0.0.1:8000/api`. During development run the two
servers separately:

```bat
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t backend\public backend\router.php
C:\xampp\php\php.exe -S 127.0.0.1:5173 -t frontend
```

Or just double-click `start.bat` in the repository root.

## Deploy

### Vercel

Import the repository. The included `vercel.json` uses `frontend/` as the
output directory and runs `frontend/build-config.mjs`. Set the environment
variable `AEROCARE_API_BASE` to the backend URL, then deploy. No framework.

### Netlify

Import the repository. The included `netlify.toml` sets the base to
`frontend/`, publishes that folder and runs the config build step. Set
`AEROCARE_API_BASE` under **Site settings → Environment variables**.

### GitHub Pages

1. Push to GitHub and open **Settings → Pages → Source: GitHub Actions**.
2. Add a repository variable **`AEROCARE_API_BASE`** with the backend URL.
3. Push to `main` (or run the “Deploy frontend to GitHub Pages” workflow).

The workflow in `.github/workflows/pages.yml` publishes `frontend/`. Hash
routing (`#/dashboard`) means no server rewrites are needed. The site works
from a project sub-path such as `https://user.github.io/aerospace/`.

### cPanel / static hosting

Upload the **contents** of `frontend/` into `public_html` (or a subfolder) and
edit `config.js` to the backend URL. The included `.htaccess` only adds
security/cache headers and is optional.

## Security notes

- Tokens are kept in `localStorage`; the API URL must use HTTPS in production.
- Set `AEROCARE_CORS_ORIGINS` on the backend to the exact frontend origin.
- If you change the backend URL later, use the `?api=` override or redeploy.
