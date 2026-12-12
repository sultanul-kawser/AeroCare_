<?php
declare(strict_types=1);

/**
 * Small JSON landing page for the backend service.
 * The actual REST API lives at /api.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

echo json_encode([
    'ok'      => true,
    'service' => 'AeroCare API',
    'version' => '1.0',
    'health'  => '/api/health',
    'frontend' => 'Deploy the frontend/ folder separately on Vercel, Netlify or GitHub Pages.',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
