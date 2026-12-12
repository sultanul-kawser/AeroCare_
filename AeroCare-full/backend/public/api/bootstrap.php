<?php
declare(strict_types=1);

/**
 * AeroCare API bootstrap: config, CORS, session and shared libraries.
 *
 * The front end is deployed separately (Vercel/Netlify/GitHub Pages), so the
 * API must answer cross-origin requests. Authentication uses an
 * Authorization: Bearer token; session cookies remain available for same-origin
 * use and for command-line testing.
 */
$ROOT = dirname(__DIR__, 2);
$CONFIG = require $ROOT . '/config.php';

date_default_timezone_set($CONFIG['timezone'] ?? 'UTC');
mb_internal_encoding('UTF-8');

/**
 * Emit CORS headers. When an allow-list is configured the matching origin is
 * echoed back and credentials are allowed; "*" keeps local development simple.
 */
function aerocare_cors(array $config): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowed = $config['cors']['origins'] ?? ['*'];
    $wildcard = in_array('*', $allowed, true);

    if ($origin !== '') {
        if ($wildcard) {
            header('Access-Control-Allow-Origin: *');
        } elseif (in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
        }
        header('Vary: Origin');
    }

    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Accept, Authorization, Content-Type');
    header('Access-Control-Max-Age: 86400');
}

aerocare_cors($CONFIG);

// Answer browser preflight requests before touching the database or session.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => $https,
        'samesite' => $CONFIG['session']['samesite'] ?? 'Lax',
        'path'     => '/',
    ]);
    session_start();
}

require_once __DIR__ . '/lib/Http.php';
require_once __DIR__ . '/lib/Db.php';
require_once __DIR__ . '/lib/Auth.php';
