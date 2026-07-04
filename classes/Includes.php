<?php

/**
 * Centralized Include File
 * Loads all necessary classes and configurations automatically
 * Uses lazy-loading via SPL autoloader for better performance
 */

// Load configuration first
require_once __DIR__ . '/../config/config.php';

// SPL Autoloader - loads classes only when needed (lazy loading)
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// ============================================================
// Global session hijack detection (fingerprint binding).
// Runs for every request that includes this file, not just the two dev-tool
// endpoints that used to call it explicitly. No-op for anonymous sessions.
// ============================================================
Security::validateSession();

// ============================================================
// Global CSRF enforcement for all Ajax/php endpoints
// Any state-changing request (POST/PUT/PATCH/DELETE) must carry
// a valid CSRF token either in the X-CSRF-Token header (Ajax) or
// the csrf_token POST field (form submissions).
// GET / HEAD requests are read-only and exempt.
// ============================================================
$_csrfMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (in_array($_csrfMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
    $expectedToken = $_SESSION['csrf_token'] ?? '';
    $suppliedToken = $_SERVER['HTTP_X_CSRF_TOKEN']
                  ?? $_POST['csrf_token']
                  ?? '';

    if ($expectedToken === '' || !hash_equals($expectedToken, $suppliedToken)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid or missing CSRF token.']);
        exit;
    }
}
unset($_csrfMethod);
