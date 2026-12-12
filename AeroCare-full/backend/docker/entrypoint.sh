#!/bin/sh
set -e

# Wait until the database accepts connections. This makes container start-up
# deterministic when MariaDB is still initialising.
php -r '
$c = require "/var/www/html/config.php";
$db = $c["db"];
$dsn = sprintf("mysql:host=%s;port=%d;charset=utf8mb4", $db["host"], $db["port"]);
$last = null;
for ($i = 0; $i < 40; $i++) {
    try { new PDO($dsn, $db["user"], $db["pass"]); exit(0); }
    catch (Throwable $e) { $last = $e; sleep(1); }
}
fwrite(STDERR, "Database not reachable: " . $last->getMessage() . "\n");
exit(1);
'

# Install only when the schema is not present yet, so restarts keep data.
if ! php -r '
$c = require "/var/www/html/config.php";
$db = $c["db"];
$dsn = sprintf("mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4", $db["host"], $db["port"], $db["name"]);
try {
    $pdo = new PDO($dsn, $db["user"], $db["pass"]);
    $pdo->query("SELECT 1 FROM users LIMIT 1");
    exit(0);
} catch (Throwable $e) {
    exit(1);
}
'; then
    echo "AeroCare: initialising database..."
    php /var/www/html/database/install.php
fi

# PaaS platforms (Render, Railway, Fly.io) inject PORT. Default to 80 locally.
PORT="${PORT:-80}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
