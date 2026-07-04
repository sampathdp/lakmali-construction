<?php
/**
 * Database Configuration
 * Shared between main application and backup system
 */

// Load .env secrets (safe no-op if file absent or already loaded)
if (function_exists('getenv') && !defined('_ENV_LOADED')) {
    require_once __DIR__ . '/env.php';
    define('_ENV_LOADED', true);
}

// Auto-detect "local" for informational/UX purposes only (e.g. the BASE_URL and
// session cookie 'secure' flag below). This is NOT a security boundary — SERVER_NAME
// can be influenced by a client-supplied Host header on some vhost configurations.
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1']);

if (!defined('IS_PRODUCTION')) {
    // Environment is determined by an explicit, non-request-derived marker file
    // rather than SERVER_NAME/HTTP_HOST (spoofable via the Host header) or PHP_OS
    // (a Windows-hosted production server would otherwise be misclassified as
    // "local", silently enabling verbose errors and root/blank-password DB creds).
    // config/.local-dev must only ever exist on a developer's own machine — it is
    // gitignored and excluded from the CI deploy artifact, so it can never exist
    // on a real deployment.
    $isLocalDevMachine = file_exists(__DIR__ . '/.local-dev');
    define('IS_PRODUCTION', !$isLocalDevMachine);
}


if (!IS_PRODUCTION) {
    // Local Development
    if (!defined('DB_HOST'))
        define('DB_HOST', 'localhost');
    if (!defined('DB_NAME'))
        define('DB_NAME', 'itemrent');
    if (!defined('DB_USER'))
        define('DB_USER', 'root');
    if (!defined('DB_PASS'))
        define('DB_PASS', '');
    if (!defined('DB_CHARSET'))
        define('DB_CHARSET', 'utf8mb4');

    // Development settings
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    // Production Server — credentials MUST come from environment / .env file
    $dbHost = getenv('DB_HOST_PROD');
    $dbName = getenv('DB_NAME_PROD');
    $dbUser = getenv('DB_USER_PROD');
    $dbPass = getenv('DB_PASS_PROD');

    if ($dbHost === false || $dbName === false || $dbUser === false || $dbPass === false) {
        error_log('FATAL: Required database environment variables are not set (DB_HOST_PROD, DB_NAME_PROD, DB_USER_PROD, DB_PASS_PROD).');
        die('Application configuration error. Please contact the administrator.');
    }

    if (!defined('DB_HOST'))
        define('DB_HOST', $dbHost);
    if (!defined('DB_NAME'))
        define('DB_NAME', $dbName);
    if (!defined('DB_USER'))
        define('DB_USER', $dbUser);
    if (!defined('DB_PASS'))
        define('DB_PASS', $dbPass);
    if (!defined('DB_CHARSET'))
        define('DB_CHARSET', 'utf8mb4');

    // Production settings
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    // BASE_PATH might not be defined if included from backup-system
    if (defined('BASE_PATH')) {
        ini_set('error_log', BASE_PATH . '/logs/error.log');
    }
}
