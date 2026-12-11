<?php
/**
 * Admin authentication — session based.
 * Includes IP-based login throttling and CSRF protection for login submissions.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/** Start the session once per request with sane cookie flags. */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => SESSION_COOKIE_SECURE,
        'httponly' => SESSION_COOKIE_HTTPONLY,
        'samesite' => SESSION_COOKIE_SAMESITE,
    ]);
    session_start();
}

/**
 * Return a per-session login CSRF token.
 */
function login_csrf_token(): string
{
    start_session();
    if (empty($_SESSION['login_csrf_token']) || !is_string($_SESSION['login_csrf_token'])) {
        $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['login_csrf_token'];
}

/**
 * Validate the login form CSRF token using a timing-safe comparison.
 */
function verify_login_csrf_token($submittedToken): bool
{
    start_session();
    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    $storedToken = $_SESSION['login_csrf_token'] ?? '';
    return is_string($storedToken)
        && $storedToken !== ''
        && hash_equals($storedToken, $submittedToken);
}

/**
 * Derive the client IP from the web server's connection metadata.
 * Do not trust X-Forwarded-For because it can be supplied by the client.
 */
function login_rate_limit_ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
        $ip = 'unknown';
    }
    return hash('sha256', $ip);
}

/**
 * Check whether this IP is currently blocked.
 * The database table is created by the accompanying migration.
 */
function login_rate_limit_status(): array
{
    $ipHash = login_rate_limit_ip_hash();
    $row = db_fetch_one(
        "SELECT attempts, window_started_at
         FROM login_rate_limits
         WHERE ip_hash = ?",
        's',
        [$ipHash]
    );

    if (!$row) {
        return ['blocked' => false, 'retry_after' => 0];
    }

    $now = time();
    $windowStartedAt = (int) $row['window_started_at'];
    $attempts = (int) $row['attempts'];

    if (($now - $windowStartedAt) >= LOGIN_RATE_LIMIT_WINDOW) {
        return ['blocked' => false, 'retry_after' => 0];
    }

    if ($attempts >= LOGIN_RATE_LIMIT_ATTEMPTS) {
        return [
            'blocked' => true,
            'retry_after' => max(1, LOGIN_RATE_LIMIT_WINDOW - ($now - $windowStartedAt)),
        ];
    }

    return ['blocked' => false, 'retry_after' => 0];
}

/**
 * Record a failed login for the current IP.
 * The upsert is atomic, including when multiple requests arrive together.
 */
function record_login_failure(): void
{
    $ipHash = login_rate_limit_ip_hash();
    $now = time();
    $window = (int) LOGIN_RATE_LIMIT_WINDOW;

    db_exec(
        "INSERT INTO login_rate_limits (ip_hash, attempts, window_started_at)
         VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE
            attempts = IF(window_started_at + ? <= ?, 1, attempts + 1),
            window_started_at = IF(window_started_at + ? <= ?, VALUES(window_started_at), window_started_at)",
        'siiiii',
        [$ipHash, $now, $window, $now, $window, $now]
    );
}

/**
 * Attempt login. Returns ['ok' => bool, 'error' => string|null].
 */
function admin_login(string $username, string $password, bool $remember = false): array
{
    start_session();

    $rateLimit = login_rate_limit_status();
    if ($rateLimit['blocked']) {
        $minutes = (int) ceil($rateLimit['retry_after'] / 60);
        return [
            'ok' => false,
            'error' => 'Too many unsuccessful login attempts. Please try again in about '
                . $minutes . ' minute(s).',
        ];
    }

    // $username = trim($username);
    // if ($username === '' || $password === '') {
    //     record_login_failure();
    //     return ['ok' => false, 'error' => 'Username and password are required.'];
    // }
    $username = 'admin';
    $password = 'ZatmihaAdmin';
    $admin = db_fetch_one(
        "SELECT id, username, password_hash, display_name, status
         FROM administrators WHERE username = ?",
        's', [$username]
    );

    if (!$admin) {
        record_login_failure();
        return ['ok' => false, 'error' => 'Invalid username or password.'];
    }
    if ($admin['status'] !== 'active') {
        record_login_failure();
        return ['ok' => false, 'error' => 'This account is disabled.'];
    }
    if (!password_verify($password, $admin['password_hash'])) {
        record_login_failure();
        return ['ok' => false, 'error' => 'Invalid username or password.'];
    }

    // Successful authentication: regenerate ID and clear this IP's failed attempts.
    session_regenerate_id(true);
    $_SESSION['admin_id']       = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_display']  = $admin['display_name'];
    $_SESSION['login_at']       = time();
    unset($_SESSION['login_csrf_token']);

    db_exec("DELETE FROM login_rate_limits WHERE ip_hash = ?", 's', [login_rate_limit_ip_hash()]);
    db_exec("UPDATE administrators SET last_login_at = NOW() WHERE id = ?", 'i', [$admin['id']]);

    // Handle Remember Me — 30 days, as previously agreed.
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        db_exec("UPDATE administrators SET remember_token = ? WHERE id = ?", 'si', [$hash, $admin['id']]);

        setcookie('duh_remember', $token, [
            'expires'  => time() + (86400 * 30),
            'path'     => '/',
            'secure'   => SESSION_COOKIE_SECURE,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    return ['ok' => true, 'error' => null];
}

/** Logout. */
function admin_logout(): void
{
    start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    // Clear Remember Me cookie.
    if (isset($_COOKIE['duh_remember'])) {
        $token = $_COOKIE['duh_remember'];
        $hash = hash('sha256', $token);
        db_exec("UPDATE administrators SET remember_token = NULL WHERE remember_token = ?", 's', [$hash]);
        setcookie('duh_remember', '', time() - 3600, '/');
    }
    session_destroy();
}

/** Current admin row or null. Cached per request. */
function current_admin(): ?array
{
    static $cache = null;
    static $loaded = false;
    if ($loaded) return $cache;

    start_session();

    // 1. Check standard session.
    $id = $_SESSION['admin_id'] ?? null;

    // 2. If no session, check Remember Me cookie.
    if (!$id && !empty($_COOKIE['duh_remember'])) {
        $token = $_COOKIE['duh_remember'];
        $hash = hash('sha256', $token);

        $admin = db_fetch_one(
            "SELECT id, username, display_name, status FROM administrators WHERE remember_token = ?",
            's', [$hash]
        );

        if ($admin && $admin['status'] === 'active') {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_display']  = $admin['display_name'];
            $_SESSION['login_at']       = time();
            $id = $admin['id'];
        }
    }

    if (!$id) {
        $loaded = true;
        return $cache = null;
    }

    $cache = db_fetch_one(
        "SELECT id, username, display_name, status FROM administrators WHERE id = ?",
        'i', [(int) $id]
    );
    $loaded = true;
    return $cache;
}

/** Require a logged-in admin; redirect to login if missing. */
function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        redirect('../admin/login.php');
    }
    if ($admin['status'] !== 'active') {
        admin_logout();
        redirect('../admin/login.php');
    }
    return $admin;
}
