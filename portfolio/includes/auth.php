<?php
/**
 * Admin authentication.
 * - Passwords are stored with password_hash() (bcrypt/argon2), never in plain text.
 * - Sessions: HttpOnly + SameSite cookies, strict mode, ID regenerated on login.
 * - Brute force: after 5 failed logins from one IP, further attempts are blocked
 *   for 15 minutes.
 */

const ADMIN_SESSION_TTL   = 7200; // 2 hours of inactivity
const LOGIN_MAX_ATTEMPTS  = 5;
const LOGIN_BLOCK_MINUTES = 15;

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    session_name('portfolio_sid');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL,
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function client_ip(): string
{
    // REMOTE_ADDR only: X-Forwarded-For can be forged by the visitor.
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_admin(): bool
{
    if (empty($_SESSION['admin_id'])) {
        return false;
    }
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > ADMIN_SESSION_TTL) {
        admin_logout();
        return false;
    }
    $_SESSION['last_seen'] = time();
    return true;
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect(url('admin/login.php'));
    }
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
}

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
    start_secure_session(); // fresh session so flash messages still work
}

function login_blocked(): bool
{
    $n = (int) db_val(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_BLOCK_MINUTES . ' MINUTE)',
        [client_ip()]
    );
    return $n >= LOGIN_MAX_ATTEMPTS;
}

function record_failed_login(): void
{
    db_exec('INSERT INTO login_attempts (ip_address) VALUES (?)', [client_ip()]);
    db_exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

/** Returns true and starts the admin session when the credentials are valid. */
function attempt_login(string $username, string $password): bool
{
    $admin = db_one('SELECT id, username, password_hash FROM admins WHERE username = ?', [$username]);

    // Always run password_verify so response time doesn't reveal valid usernames.
    $hash = $admin['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    $ok   = password_verify($password, $hash);

    if (!$admin || !$ok) {
        record_failed_login();
        return false;
    }

    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
    }
    db_exec('DELETE FROM login_attempts WHERE ip_address = ?', [client_ip()]);
    db_exec('UPDATE admins SET last_login = NOW() WHERE id = ?', [$admin['id']]);

    session_regenerate_id(true);
    $_SESSION['admin_id']   = (int) $admin['id'];
    $_SESSION['admin_name'] = $admin['username'];
    $_SESSION['last_seen']  = time();
    return true;
}
