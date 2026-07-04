<?php
/**
 * Main Configuration File
 * Centralized configuration for the entire application
 */
// Prevent direct access
if (!defined('APP_INIT')) {
    define('APP_INIT', true);
}
// ============================================
// PATH CONFIGURATION
// ============================================
define('BASE_PATH', dirname(__DIR__));
// Auto-detect base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
// For local: http://localhost/construction/
// For live: https://yourdomain.com/
if (in_array($host, ['localhost', '127.0.0.1', '::1'])) {
    define('BASE_URL', $protocol . $host . '/construction/');
} else {
    // For live server - adjust if your app is in a subdirectory
    define('BASE_URL', $protocol . $host . '/');
}
define('UPLOAD_PATH', BASE_PATH . '/uploads/');

// ============================================
// SECURITY HEADERS (defense-in-depth)
// config.php runs on every request; .htaccess (mod_headers) is authoritative and
// wins when present, but this PHP-level fallback keeps the same protections in
// place even if .htaccess is ever not honored (e.g. AllowOverride None, or a
// migration away from Apache). Required directly rather than via the SPL
// autoloader, which is not registered yet at this point in the bootstrap.
// ============================================
require_once BASE_PATH . '/classes/Security.php';
Security::setHeaders();

// ============================================
// APPLICATION SETTINGS
// ============================================
define('APP_NAME', 'Construction Management System');
define('APP_VERSION', '1.0.0');
// ============================================
// DATABASE CONFIGURATION
// ============================================
require_once __DIR__ . '/database.php';

// ============================================
// SECURITY SETTINGS
// ============================================
define('SESSION_TIMEOUT', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 8);

// ============================================
// SMS SETTINGS (Text.lk) — loaded from .env
// ============================================
define('TEXTLK_API_TOKEN', getenv('TEXTLK_API_TOKEN') ?: '');
define('TEXTLK_SENDER_ID', getenv('TEXTLK_SENDER_ID') ?: '');

// ============================================
// STATUS CONSTANTS
// ============================================
define('STATUS_OPEN', 'Open');
define('STATUS_PENDING', 'Pending');
define('STATUS_CLOSED', 'Closed');
define('STATUS_IN_PROGRESS', 'In Progress');
define('STATUS_COMPLETED', 'Completed');
// ============================================
// TIMEZONE
// ============================================
date_default_timezone_set('Asia/Colombo');
// ============================================
// SESSION CONFIGURATION
// ============================================
$isSecure = strpos($protocol, 'https') === 0;
if (session_status() === PHP_SESSION_NONE) {
    // Only set cookie params if session hasn't started yet
    if (version_compare(PHP_VERSION, '7.3.0', '>=')) {
        // For PHP 7.3.0 and above
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => $host,
            'secure' => !$isLocal && $isSecure,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
    } else {
        // For PHP versions below 7.3.0
        session_set_cookie_params(
            0, // lifetime
            '/', // path
            $host, // domain
            !$isLocal && $isSecure, // secure
            true // httponly
            // Note: samesite is not supported in older PHP versions
        );
    }
    session_start();
}
// Check session timeout FIRST
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > SESSION_TIMEOUT)) {
    session_unset();
    session_destroy();
    session_start();

    // Auto-redirect to login on timeout (except for AJAX and login page)
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    $isLoginPage = strpos($_SERVER['REQUEST_URI'], 'login.php') !== false;

    if (!$isAjax && !$isLoginPage) {
        redirect(BASE_URL . 'views/auth/login.php?timeout=1');
    }
}
$_SESSION['LAST_ACTIVITY'] = time();

// Generate CSRF token if not exists (AFTER timeout check)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// ============================================
// HELPER FUNCTIONS
// ============================================
function dd($data)
{
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    exit();
}
function escHtml($str)
{
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
function redirect($url)
{
    header("Location: $url");
    exit();
}
function asset($path)
{
    $cleanPath = ltrim($path, '/');
    $fullPath = BASE_PATH . '/assets/' . $cleanPath;
    $version = file_exists($fullPath) ? filemtime($fullPath) : APP_VERSION;
    return BASE_URL . 'assets/' . $cleanPath . '?v=' . $version;
}

function ajax_asset($path)
{
    $cleanPath = ltrim($path, '/');
    $fullPath = BASE_PATH . '/Ajax/' . $cleanPath;
    $version = file_exists($fullPath) ? filemtime($fullPath) : APP_VERSION;
    return BASE_URL . 'Ajax/' . $cleanPath . '?v=' . $version;
}
function isLoggedIn()
{
    return isset($_SESSION['id']) && !empty($_SESSION['id']);
}
function requireLogin()
{
    if (!isLoggedIn()) {
        redirect(BASE_URL . 'views/auth/login.php');
    }
}
function hasRole($roles)
{
    if (!isLoggedIn())
        return false;
    $userRole = $_SESSION['user_role'] ?? '';
    return is_array($roles) ? in_array($userRole, $roles) : $userRole === $roles;
}
function requireRole($roles)
{
    requireLogin();
    if (!hasRole($roles)) {
        http_response_code(403);
        die('<h1>403 Forbidden</h1><p>Access denied.</p>');
    }
}

/**
 * Check if user has permission to view current page
 * @param string $permissionName Permission to check (default: "View")
 * @return bool
 */
function hasPagePermission($permissionName = 'View')
{
    if (!isLoggedIn()) {
        return false;
    }

    // UserPermission class will be loaded via Includes.php
    return UserPermission::checkPagePermission($_SESSION['id'], $permissionName, $_SESSION['company_id'] ?? null);
}

/**
 * Require page permission - redirect to access denied if not authorized
 * @param string $permissionName Permission to check (default: "View")
 */
function requirePagePermission($permissionName = 'View')
{
    requireLogin();

    if (!hasPagePermission($permissionName)) {
        redirect(BASE_URL . 'views/auth/access_denied.php');
    }
}

/**
 * Global Authentication Guard
 * Automatically protects all pages that include this config file.
 * Excludes login page, static assets, and AJAX calls (which return JSON instead).
 */
$currentUrl = $_SERVER['REQUEST_URI'] ?? '';
$isAuthPage = strpos($currentUrl, 'views/auth/') !== false;
$isAjaxCall = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
$isApiCall = strpos($currentUrl, '/Ajax/php/') !== false;

if (php_sapi_name() !== 'cli' && !isLoggedIn() && !$isAuthPage && !$isAjaxCall && !$isApiCall) {
    // Save current URL for potential redirect after login (optional future enhancement)
    // $_SESSION['redirect_after_login'] = $currentUrl;
    redirect(BASE_URL . 'views/auth/login.php?error=expired');
}

?>