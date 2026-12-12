<?php
declare(strict_types=1);

/* -------------------------------------------------------------------------
   Authentication
   -------------------------------------------------------------------------
   Two mechanisms are supported:

   - Stateless bearer tokens (default for the split frontend/backend
     deployment). The token is an HMAC-signed payload, so it works across
     origins and survives PHP restarts. It expires after config.auth.ttl.
   - PHP session cookies (kept for same-origin installs and CLI testing).

   Both resolve to the same user shape, so all role checks are unchanged.
   ------------------------------------------------------------------------- */

function aerocare_b64url_encode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function aerocare_b64url_decode(string $value)
{
    $value = strtr($value, '-_', '+/');
    $padding = strlen($value) % 4;
    if ($padding > 0) {
        $value .= str_repeat('=', 4 - $padding);
    }
    return base64_decode($value, true);
}

function bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($header === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0) {
                $header = (string) $value;
                break;
            }
        }
    }

    if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', (string) $header, $matches) === 1) {
        return $matches[1];
    }
    return null;
}

function auth_secret(): string
{
    return (string) ($GLOBALS['CONFIG']['auth']['secret'] ?? 'aerocare-dev-secret-change-me');
}

function auth_ttl(): int
{
    return max(300, (int) ($GLOBALS['CONFIG']['auth']['ttl'] ?? 43200));
}

/**
 * Create a signed token for a user. The password fingerprint means a password
 * change invalidates every outstanding token for that account.
 */
function issue_token(array $user): array
{
    $row = db_one('SELECT password_hash FROM users WHERE id = ? AND is_active = 1', [$user['id']]);
    if ($row === null) {
        throw new ApiException('User is no longer active', 401);
    }

    $now = time();
    $expires = $now + auth_ttl();
    $payload = json_encode([
        'v'   => 1,
        'uid' => (int) $user['id'],
        'iat' => $now,
        'exp' => $expires,
        'pv'  => substr(hash('sha256', (string) $row['password_hash']), 0, 24),
    ], JSON_UNESCAPED_SLASHES);

    $encoded = aerocare_b64url_encode((string) $payload);
    $signature = hash_hmac('sha256', $encoded, auth_secret(), true);

    return [
        'token'      => $encoded . '.' . aerocare_b64url_encode($signature),
        'expires_at' => date('c', $expires),
        'expires_in' => auth_ttl(),
    ];
}

/** Validate a bearer token and reload the user's current role from the DB. */
function user_from_token(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return null;
    }

    [$encoded, $signature] = $parts;
    $provided = aerocare_b64url_decode($signature);
    if ($provided === false) {
        return null;
    }
    $expected = hash_hmac('sha256', $encoded, auth_secret(), true);
    if (!hash_equals($expected, $provided)) {
        return null;
    }

    $raw = aerocare_b64url_decode($encoded);
    if ($raw === false) {
        return null;
    }
    $claims = json_decode($raw, true);
    if (!is_array($claims) || empty($claims['uid']) || empty($claims['exp'])) {
        return null;
    }
    if ((int) $claims['exp'] < time()) {
        return null;
    }

    $row = db_one(
        'SELECT id, username, password_hash, full_name, role, technician_id
           FROM users WHERE id = ? AND is_active = 1',
        [(int) $claims['uid']]
    );
    if ($row === null) {
        return null;
    }

    $fingerprint = substr(hash('sha256', (string) $row['password_hash']), 0, 24);
    if (!isset($claims['pv']) || !hash_equals($fingerprint, (string) $claims['pv'])) {
        return null;
    }

    return public_user($row);
}

function current_user(): ?array
{
    $token = bearer_token();
    if ($token !== null) {
        return user_from_token($token);
    }
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        Http::error('Authentication required', 401);
    }
    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        Http::error('Your role (' . $user['role'] . ') is not allowed to perform this action', 403);
    }
    return $user;
}

function public_user(array $row): array
{
    return [
        'id'            => (int) $row['id'],
        'username'      => $row['username'],
        'full_name'     => $row['full_name'],
        'role'          => $row['role'],
        'technician_id' => $row['technician_id'] !== null ? (int) $row['technician_id'] : null,
    ];
}

function do_login(string $username, string $password): array
{
    $row = db_one(
        'SELECT id, username, password_hash, full_name, role, technician_id
           FROM users WHERE username = ? AND is_active = 1',
        [$username]
    );

    if ($row === null || !password_verify($password, $row['password_hash'])) {
        throw new ApiException('Invalid username or password', 401);
    }

    $user = public_user($row);
    $_SESSION['user'] = $user;
    db_actor($user['id']);

    db()->prepare(
        "INSERT INTO audit_log (table_name, record_id, action, changed_by, reason)
         VALUES ('users', ?, 'LOGIN', ?, 'session login')"
    )->execute([$user['id'], $user['id']]);

    return $user;
}

function do_logout(): void
{
    $user = current_user();
    if ($user !== null) {
        db_actor($user['id']);
        db()->prepare(
            "INSERT INTO audit_log (table_name, record_id, action, changed_by, reason)
             VALUES ('users', ?, 'LOGIN', ?, 'session logout')"
        )->execute([$user['id'], $user['id']]);
    }
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/** Which navigation sections the role can see (used by the UI). */
function permissions_for(string $role): array
{
    $all = ['dashboard', 'fleet', 'components', 'workorders', 'alerts', 'monitoring',
            'inventory', 'maintenance', 'people', 'reports', 'audit', 'demo'];

    switch ($role) {
        case 'Admin':
            return $all;
        case 'Engineer':
            return ['dashboard', 'fleet', 'components', 'workorders', 'alerts', 'monitoring',
                    'inventory', 'maintenance', 'people', 'reports', 'audit', 'demo'];
        case 'Technician':
            return ['dashboard', 'fleet', 'components', 'workorders', 'alerts', 'monitoring', 'reports'];
        case 'Inspector':
            return ['dashboard', 'fleet', 'components', 'workorders', 'alerts', 'monitoring',
                    'reports', 'audit'];
        case 'Store Manager':
            return ['dashboard', 'inventory', 'alerts', 'reports'];
        default:
            return ['dashboard'];
    }
}
