import { writeFileSync } from 'node:fs';

/**
 * Optional build step for Vercel, Netlify and GitHub Pages.
 *
 * Set AEROCARE_API_BASE in the hosting dashboard, for example:
 *   AEROCARE_API_BASE=https://aerocare-api.onrender.com/api
 *
 * When the variable is absent the committed frontend/config.js is kept, so
 * local development continues to work.
 */
const base = (process.env.AEROCARE_API_BASE || '').trim();

if (!base) {
  console.log('AEROCARE_API_BASE is not set; keeping the committed config.js.');
  process.exit(0);
}

const clean = base.replace(/\/+$/, '');
const content = `window.AEROCARE_CONFIG = {\n  apiBase: ${JSON.stringify(clean)},\n};\n`;
writeFileSync(new URL('./config.js', import.meta.url), content, 'utf8');
console.log('Wrote frontend/config.js with apiBase = ' + clean);
