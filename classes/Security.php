<?php
/**
 * Security Class
 * Centralizes all security-related operations for the application.
 */
class Security
{
    /**
     * Set essential security headers to protect against modern web attacks.
     */
    /**
     * PHP-level fallback for the same security headers set in .htaccess.
     * .htaccess (mod_headers) is authoritative and wins on any web server where
     * it is honored — "Header always set" replaces rather than appends, so there
     * is no conflict. This exists purely as defense-in-depth for environments
     * where .htaccess is not processed (e.g. AllowOverride None, or a migration
     * away from Apache). Keep these values identical to .htaccess.
     */
    public static function setHeaders()
    {
        if (headers_sent()) return;

        // Prevent Clickjacking
        header('X-Frame-Options: DENY');

        // Prevent MIME sniffing
        header('X-Content-Type-Options: nosniff');

        // Basic XSS Protection for older browsers
        header('X-XSS-Protection: 1; mode=block');

        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin');

        // Permissions policy — restrict unnecessary browser features
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');

        // Content-Security-Policy — kept identical to .htaccess's allowlist
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' cdnjs.cloudflare.com cdn.jsdelivr.net cdn.datatables.net; style-src 'self' 'unsafe-inline' cdnjs.cloudflare.com cdn.jsdelivr.net fonts.googleapis.com cdn.datatables.net; font-src 'self' fonts.gstatic.com cdnjs.cloudflare.com; img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'none';");

        header_remove('X-Powered-By');
    }

    /**
     * Escape output for use in HTML to prevent XSS.
     * Alias for htmlspecialchars.
     */
    public static function e($string)
    {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Verify if the provided CSRF token matches the session token.
     */
    public static function verifyCsrf($token = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = $token ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (empty($token) || empty($sessionToken) || !hash_equals($sessionToken, $token)) {
            // Log security event
            error_log("CSRF verification failed for user " . ($_SESSION['username'] ?? 'unknown') . " from IP " . $_SERVER['REMOTE_ADDR']);
            return false;
        }

        return true;
    }

    /**
     * Generate session fingerprint for session binding.
     */
    public static function getFingerprint()
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        // We use IP prefix (first 2 octets) for better stability on mobile networks, 
        // or full IP for maximum security on fixed networks.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        return hash('sha256', $userAgent . $ip . 'GaragePulseSalt');
    }

    /**
     * Validate session fingerprint.
     */
    public static function validateSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Only validate if user is logged in
        if (isset($_SESSION['id'])) {
            $fingerprint = self::getFingerprint();
            
            if (!isset($_SESSION['fingerprint'])) {
                $_SESSION['fingerprint'] = $fingerprint;
            } elseif ($_SESSION['fingerprint'] !== $fingerprint) {
                // Potential session hijacking!
                error_log("Session fingerprint mismatch! Potential hijacking detected for User ID " . $_SESSION['id']);
                self::logout();
                return false;
            }
        }
        return true;
    }

    /**
     * Secure logout.
     */
    public static function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
