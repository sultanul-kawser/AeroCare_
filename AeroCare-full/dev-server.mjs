import { existsSync, statSync } from 'node:fs';
import { join, extname } from 'node:path';

const FRONTEND_DIR = join(import.meta.dir, 'frontend');
const API_TARGET = (process.env.AEROCARE_API_TARGET || 'http://127.0.0.1:8000').replace(/\/+$/, '');
const PORT = Number(process.env.PORT || 5173);

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.mjs': 'application/javascript; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.ico': 'image/x-icon',
  '.woff': 'font/woff',
  '.woff2': 'font/woff2',
};

function contentType(path) {
  return MIME[extname(path).toLowerCase()] || 'application/octet-stream';
}

function safePath(urlPath) {
  const raw = decodeURIComponent((urlPath || '/').split('?')[0].split('#')[0]);
  const clean = raw === '/' ? '/index.html' : raw;
  const full = join(FRONTEND_DIR, clean.replace(/^\/+/, ''));
  if (!full.startsWith(FRONTEND_DIR)) return null;
  return full;
}

async function proxyApi(req, url) {
  const target = API_TARGET + url.pathname + url.search;
  const headers = new Headers(req.headers);
  headers.set('x-forwarded-host', url.host);
  headers.set('x-forwarded-proto', url.protocol.replace(':', ''));
  // Keep origin for backend CORS logging; backend also allows it.
  const init = {
    method: req.method,
    headers,
    body: (req.method === 'GET' || req.method === 'HEAD') ? undefined : await req.arrayBuffer(),
    redirect: 'manual',
  };
  try {
    const res = await fetch(target, init);
    const outHeaders = new Headers(res.headers);
    // When served same-origin through this proxy, CORS is not needed, but
    // keeping backend headers is harmless.
    return new Response(res.body, { status: res.status, headers: outHeaders });
  } catch (err) {
    return Response.json({ ok: false, error: 'API proxy error: ' + err.message + '. Is the PHP backend running on ' + API_TARGET + '?' }, { status: 502 });
  }
}

const server = Bun.serve({
  port: PORT,
  async fetch(req) {
    const url = new URL(req.url);

    // Connect frontend -> backend: proxy /api/* to the PHP API.
    if (url.pathname === '/api' || url.pathname.startsWith('/api/')) {
      return proxyApi(req, url);
    }

    // Static frontend.
    const path = safePath(url.pathname);
    if (!path) return new Response('Forbidden', { status: 403 });

    let file = path;
    if (existsSync(file) && statSync(file).isDirectory()) file = join(file, 'index.html');
    if (!existsSync(file)) {
      // SPA-friendly fallback: serve index for extensionless routes.
      if (!extname(url.pathname)) {
        file = join(FRONTEND_DIR, 'index.html');
      } else {
        return new Response('Not found', { status: 404 });
      }
    }

    const body = Bun.file(file);
    return new Response(body, {
      headers: {
        'Content-Type': contentType(file),
        'Cache-Control': extname(file) === '.html' ? 'no-store' : 'public, max-age=3600',
      },
    });
  },
});

console.log(`AeroCare dev server (Bun)`);
console.log(`  Frontend: http://127.0.0.1:${server.port}`);
console.log(`  API proxy: http://127.0.0.1:${server.port}/api  ->  ${API_TARGET}/api`);
console.log(`  Backend must be running: php -S 127.0.0.1:8000 -t backend/public backend/router.php`);
