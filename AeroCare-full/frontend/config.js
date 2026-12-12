/* =====================================================================
   AeroCare front-end configuration
   ---------------------------------------------------------------------
   The frontend is plain static files and can be hosted on Vercel,
   Netlify, GitHub Pages, or any web server. It talks to the separate PHP
   backend over JSON.

   After deploying the backend, replace the value below with its public
   API base URL, for example:

     apiBase: 'https://aerocare-api.onrender.com/api'

   You can also override it once without editing this file by opening:

     https://your-frontend.example/?api=https://your-api.example/api

   The override is stored in localStorage for that browser.
   ===================================================================== */
window.AEROCARE_CONFIG = {
  // Local development: PHP backend API (default).
  // Bun dev server (start.bat / bun dev-server.mjs) also proxies /api on :5173,
  // so you can use '/api' for same-origin dev if you prefer.
  apiBase: 'http://127.0.0.1:8000/api',

  // Split hosting (Vercel/Netlify/GitHub Pages frontend + Render/Railway backend):
  // apiBase: 'https://your-backend.onrender.com/api',
};
