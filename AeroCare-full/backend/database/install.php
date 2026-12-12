<?php
declare(strict_types=1);

/**
 * AeroCare database installer.
 *
 *   php database/install.php            create the database if missing
 *   php database/install.php --fresh    drop and rebuild everything
 *
 * The SQL files keep their DELIMITER blocks, so this script contains a small
 * MySQL-aware statement splitter instead of relying on multi statements.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

$root = dirname(__DIR__);
$config = require $root . '/config.php';
$fresh = in_array('--fresh', $argv, true);
$db = $config['db'];

$dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $db['host'], $db['port']);

try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

    // Select the database when it already exists (shared hosting users usually
    // cannot CREATE DATABASE); only create it for a local first install.
    try {
        $pdo->exec('USE `' . $db['name'] . '`');
    } catch (PDOException $e) {
        try {
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $db['name'] . '` '
                . 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (PDOException $createError) {
            fwrite(STDERR, "Cannot create database {$db['name']}: " . $createError->getMessage() . "\n");
            fwrite(STDERR, "Create it in your hosting panel, then run this installer again.\n");
            exit(1);
        }
        $pdo->exec('USE `' . $db['name'] . '`');
    }

    if ($fresh) {
        // Drop the objects instead of the database itself. A least-privilege
        // application account can usually empty its own schema but cannot
        // CREATE DATABASE, which would make DROP DATABASE impossible to undo.
        echo "Resetting database {$db['name']} ...\n";
        reset_database($pdo);
    } else {
        // Never silently re-run the schema over an existing installation.
        try {
            $pdo->query('SELECT 1 FROM users LIMIT 1');
            echo "AeroCare is already installed in {$db['name']}.\n";
            echo "Run with --fresh to rebuild it.\n";
            exit(0);
        } catch (PDOException $e) {
            // Not installed yet: continue.
        }
    }
} catch (PDOException $e) {
    fwrite(STDERR, "Cannot connect to MySQL: " . $e->getMessage() . "\n");
    exit(1);
}

/**
 * Empty the configured schema without requiring CREATE/DROP DATABASE rights.
 * Views are removed before tables, and foreign-key checks are disabled while
 * the remaining objects are dropped.
 */
function reset_database(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    $views = $pdo->query(
        "SELECT table_name FROM information_schema.tables
          WHERE table_schema = DATABASE() AND table_type = 'VIEW'"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($views as $view) {
        $pdo->exec('DROP VIEW IF EXISTS `' . str_replace('`', '``', (string) $view) . '`');
    }

    $tables = $pdo->query(
        "SELECT table_name FROM information_schema.tables
          WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '``', (string) $table) . '`');
    }

    $routines = $pdo->query(
        'SELECT routine_name, routine_type FROM information_schema.routines
          WHERE routine_schema = DATABASE()'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($routines as $routine) {
        $kind = strtoupper((string) $routine['routine_type']) === 'FUNCTION' ? 'FUNCTION' : 'PROCEDURE';
        $name = str_replace('`', '``', (string) $routine['routine_name']);
        $pdo->exec('DROP ' . $kind . ' IF EXISTS `' . $name . '`');
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}

/**
 * Split a SQL script into statements. Understands DELIMITER directives,
 * quoted strings/identifiers, line comments and block comments.
 *
 * @return array{0: string[], 1: string} [complete statements, remainder]
 */
function split_sql(string $sql, string $delimiter): array
{
    $statements = [];
    $length = strlen($sql);
    $start = 0;
    $i = 0;
    $state = 'normal';
    $quote = '';
    $delimLength = strlen($delimiter);

    while ($i < $length) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if ($state === 'normal') {
            if ($char === '-' && $next === '-' &&
                ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
                $state = 'line-comment';
                $i += 2;
                continue;
            }
            if ($char === '#') {
                $state = 'line-comment';
                $i++;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $state = 'block-comment';
                $i += 2;
                continue;
            }
            if ($char === "'" || $char === '"' || $char === '`') {
                $state = 'quote';
                $quote = $char;
                $i++;
                continue;
            }
            if (substr($sql, $i, $delimLength) === $delimiter) {
                $piece = trim(substr($sql, $start, $i - $start));
                if ($piece !== '') {
                    $statements[] = $piece;
                }
                $i += $delimLength;
                $start = $i;
                continue;
            }
            $i++;
            continue;
        }

        if ($state === 'quote') {
            if ($char === '\\') {
                $i += 2;
                continue;
            }
            if ($char === $quote) {
                if ($next === $quote) {
                    $i += 2;
                    continue;
                }
                $state = 'normal';
            }
            $i++;
            continue;
        }

        if ($state === 'line-comment') {
            if ($char === "\n") {
                $state = 'normal';
            }
            $i++;
            continue;
        }

        // block comment
        if ($char === '*' && $next === '/') {
            $state = 'normal';
            $i += 2;
            continue;
        }
        $i++;
    }

    return [$statements, substr($sql, $start)];
}

function is_effectively_empty(string $sql): bool
{
    $stripped = preg_replace('/^\s*(?:--[^\n]*\n|#[^\n]*\n|\/\*.*?\*\/\s*)*/s', '', $sql);
    return trim((string) $stripped) === '';
}

function run_file(PDO $pdo, string $path): void
{
    $name = basename($path);
    echo "Running {$name} ...\n";
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException("Cannot read {$path}");
    }

    $delimiter = ';';
    $buffer = '';
    $lines = preg_split('/\R/', $sql);

    foreach ($lines as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m) && is_effectively_empty($buffer)) {
            $delimiter = $m[1];
            $buffer = '';
            continue;
        }

        $buffer .= $line . "\n";
        [$statements, $buffer] = split_sql($buffer, $delimiter);

        foreach ($statements as $statement) {
            if (is_effectively_empty($statement)) {
                continue;
            }
            try {
                $pdo->exec($statement);
            } catch (PDOException $e) {
                $preview = preg_replace('/\s+/', ' ', substr($statement, 0, 180));
                fwrite(STDERR, "FAILED in {$name}\n  {$preview}\n  " . $e->getMessage() . "\n");
                throw $e;
            }
        }
    }

    if (trim($buffer) !== '' && !is_effectively_empty($buffer)) {
        throw new RuntimeException("Unterminated statement at end of {$name}");
    }
}

$files = [
    '01_schema.sql',
    '02_functions.sql',
    '03_triggers.sql',
    '04_procedures.sql',
    '05_views.sql',
    '06_seed.sql',
    '08_grants.sql',
];

foreach ($files as $file) {
    $path = $root . '/sql/' . $file;
    if (!is_file($path)) {
        fwrite(STDERR, "Missing SQL file: {$path}\n");
        exit(1);
    }
    try {
        run_file($pdo, $path);
    } catch (Throwable $e) {
        // Database roles and users need global privileges. Shared-hosting
        // accounts and the container's application user usually do not have
        // them, so treat the optional grants file as best-effort.
        if ($file === '08_grants.sql') {
            fwrite(STDERR, "WARNING: skipping 08_grants.sql (insufficient privileges).\n");
            fwrite(STDERR, "         The application still works; apply grants as root if needed.\n");
            continue;
        }
        fwrite(STDERR, "Installation aborted.\n");
        exit(1);
    }
}

echo "\nAeroCare database is ready.\n";
echo "  Database : {$db['name']}\n";
echo "  Login    : admin / admin123\n";
echo "  URL      : http://127.0.0.1:8000\n";
