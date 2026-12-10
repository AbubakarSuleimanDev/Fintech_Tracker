<?php
/**
 * Application bootstrap — constants, timezone, error handling.
 * Require this first in every entry point.
 */

// --- Organization ------------------------------------------------
define('APP_NAME',     'Zawiyyatut-Tijaniyya Fil Madrasatil Imam Hassan');
define('APP_LOCATION', 'Ajaokuta, Kogi State');
define('APP_TIMEZONE', 'Africa/Lagos');
define('APP_DEBUG',    false);   // set to false in production

// --- Paths -------------------------------------------------------
define('BASE_PATH',     dirname(__DIR__));
define('INCLUDES_PATH', BASE_PATH . '/includes');
define('UPLOADS_PATH',  BASE_PATH . '/uploads');
define('PROFILES_PATH', UPLOADS_PATH . '/profiles');
define('LOGS_PATH',     BASE_PATH . '/logs');

// Resolve the project URL from the actual request path.
// This supports localhost folders with any name, domain-root deployments,
// and deployments inside a subfolder without hardcoding the project name.
$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
$scriptPath = '/' . ltrim($scriptPath, '/');

// Find the project root before entering an application subfolder.
// The mobile application lives under /zatmiha_app; admin and API routes
// belong to the root web application unless they are inside that folder.
$rootMarkers = ['/zatmiha_app/', '/admin/', '/api/'];
$markerPositions = [];
foreach ($rootMarkers as $marker) {
    $position = strpos($scriptPath, $marker);
    if ($position !== false) {
        $markerPositions[] = $position;
    }
}

if ($markerPositions) {
    $projectBasePath = substr($scriptPath, 0, min($markerPositions));
} else {
    $projectBasePath = str_replace('\\', '/', dirname($scriptPath));
    if ($projectBasePath === '/' || $projectBasePath === '.') {
        $projectBasePath = '';
    }
}

$projectBasePath = rtrim($projectBasePath, '/');
$isMobileFolder = strpos($scriptPath, '/zatmiha_app/') !== false;
$basePathUrl = $projectBasePath . ($isMobileFolder ? '/zatmiha_app' : '');
$rootBasePath = $projectBasePath;

define('BASE_URL',      $basePathUrl);
define('PROFILES_URL',  $rootBasePath . '/uploads/profiles');

// --- Database (mysqli) -------------------------------------------
// Production credentials live in the ignored, server-only includes/secrets.php file.
// Environment variables are also supported for managed deployments.
$secretsFile = __DIR__ . '/secrets.php';
$dbSecrets = is_file($secretsFile) ? require $secretsFile : [];
if (!is_array($dbSecrets)) {
    $dbSecrets = [];
}
$readDbSetting = static function (string $key, string $environmentKey, string $fallback = '') use ($dbSecrets): string {
    $environmentValue = getenv($environmentKey);
    $value = $dbSecrets[$key] ?? ($environmentValue !== false ? $environmentValue : $fallback);
    return is_scalar($value) ? (string) $value : $fallback;
};

define('DB_HOST',    $readDbSetting('host', 'ZATMIHA_DB_HOST'));
define('DB_PORT',    (int) $readDbSetting('port', 'ZATMIHA_DB_PORT', '3306'));
define('DB_USER',    $readDbSetting('user', 'ZATMIHA_DB_USER'));
define('DB_PASS',    $readDbSetting('pass', 'ZATMIHA_DB_PASS'));
define('DB_NAME',    $readDbSetting('name', 'ZATMIHA_DB_NAME'));
define('DB_CHARSET', 'utf8mb4');

// --- Session -----------------------------------------------------
define('SESSION_NAME',            'ZT_SESSION');
define('SESSION_LIFETIME',        7200);   // 2 hours
define('SESSION_COOKIE_SECURE',   true);  // true in production (HTTPS)
define('SESSION_COOKIE_HTTPONLY', true);
define('SESSION_COOKIE_SAMESITE', 'Lax');

// --- Security ----------------------------------------------------
define('PASSWORD_MIN_LENGTH',       10);
define('LOGIN_RATE_LIMIT_WINDOW',   900);   // 15 minutes
define('LOGIN_RATE_LIMIT_ATTEMPTS', 5);

// --- Business defaults -------------------------------------------
define('CURRENT_CYCLE_WEEKS',   43);        // reference only; truth lives in DB

// --- Runtime -----------------------------------------------------
date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    if (!is_dir(LOGS_PATH)) {
        @mkdir(LOGS_PATH, 0755, true);
    }
    ini_set('error_log', LOGS_PATH . '/php-error.log');
}