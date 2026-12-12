<?php
// AeroCare backend configuration. Keep this file outside the public web root.
// XAMPP defaults: MySQL user "root" with an empty password.
// Hosting: either set the AEROCARE_* environment variables, or create a
// sibling config.local.php that returns overrides (see docs/HOSTING.md).
$config = [
    'app_name' => 'AeroCare',
    'timezone' => getenv('AEROCARE_TIMEZONE') ?: 'Asia/Dhaka',
    'db' => [
        // AEROCARE_* is the primary name. The MYSQL* fallbacks match the
        // variables injected by Railway's MySQL plugin.
        'host' => getenv('AEROCARE_DB_HOST') ?: getenv('MYSQLHOST') ?: '127.0.0.1',
        'port' => (int) (getenv('AEROCARE_DB_PORT') ?: getenv('MYSQLPORT') ?: 3306),
        'name' => getenv('AEROCARE_DB_NAME') ?: getenv('MYSQLDATABASE') ?: 'aerocare',
        'user' => getenv('AEROCARE_DB_USER') ?: getenv('MYSQLUSER') ?: 'root',
        'pass' => getenv('AEROCARE_DB_PASS') !== false
            ? getenv('AEROCARE_DB_PASS')
            : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ''),
    ],
    // Stateless bearer tokens let the static front end live on a different
    // origin (Vercel, Netlify, GitHub Pages) while this API runs on Render,
    // Railway or a VPS. Set AEROCARE_AUTH_SECRET in production.
    'auth' => [
        'secret' => getenv('AEROCARE_AUTH_SECRET') ?: 'aerocare-dev-secret-change-me',
        'ttl' => (int) (getenv('AEROCARE_TOKEN_TTL') ?: 43200), // 12 hours
    ],
    // Comma-separated list of allowed browser origins. "*" is convenient for
    // local development; set the real front-end URL in production.
    // Example: AEROCARE_CORS_ORIGINS=https://aerocare.vercel.app
    'cors' => [
        'origins' => array_values(array_filter(array_map(
            'trim',
            explode(',', getenv('AEROCARE_CORS_ORIGINS') ?: '*')
        ))),
    ],
    'session' => [
        'samesite' => getenv('AEROCARE_COOKIE_SAMESITE') ?: 'Lax',
    ],
    // Used by the scripted demonstration.
    'demo' => [
        'aircraft_id'    => 1,
        'component_id'   => 1,
        'technician_id'  => 2,   // Nusrat Jahan - licensed inspector + Engine skill
        'inspector_id'   => 7,   // Kamal Uddin  - independent inspector
        'part_id'        => 1,   // engine oil filter
        'reading_value'  => 9.80,
    ],
];

// Optional per-deployment secrets kept out of source control and out of the
// web root. Return a partial array of the same shape as above.
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $overrides = require $local;
    if (is_array($overrides)) {
        $config = array_replace_recursive($config, $overrides);
    }
}

return $config;
