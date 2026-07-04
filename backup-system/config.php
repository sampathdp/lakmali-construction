<?php
/**
 * Configuration for MySQL Backup System
 */

// Set Timezone for Sri Lanka
date_default_timezone_set('Asia/Colombo');

// Load .env secrets
require_once dirname(__DIR__) . '/config/env.php';

// Database Configuration (Sync with main app)
require_once dirname(__DIR__) . '/config/database.php';

// Google Drive Configuration — loaded from .env (no hardcoded fallbacks)
$gdriveFolderId = getenv('GDRIVE_FOLDER_ID');
if ($gdriveFolderId === false) {
    error_log('FATAL: GDRIVE_FOLDER_ID environment variable is not set.');
    die('Backup configuration error: GDRIVE_FOLDER_ID missing.' . PHP_EOL);
}
if (!defined('GDRIVE_FOLDER_ID')) define('GDRIVE_FOLDER_ID', $gdriveFolderId);
if (!defined('CREDENTIALS_PATH')) define('CREDENTIALS_PATH', __DIR__ . '/credentials.json');


// Multi-Project Configuration
// Add all your databases here. Each project can optionally have its own credentials and folder ID.
define('PROJECTS', [
    'DTech' => [
        'db_name'   => DB_NAME,
        'db_user'   => DB_USER,
        'db_pass'   => DB_PASS,
        'folder_id' => GDRIVE_FOLDER_ID, // Successfully used now
    ],
]);



// OAuth2 Configuration — loaded from .env (no hardcoded fallbacks)
$gdriveClientId     = getenv('GDRIVE_CLIENT_ID');
$gdriveClientSecret = getenv('GDRIVE_CLIENT_SECRET');
$gdriveRefreshToken = getenv('GDRIVE_REFRESH_TOKEN');

if ($gdriveClientId === false || $gdriveClientSecret === false || $gdriveRefreshToken === false) {
    error_log('FATAL: One or more Google Drive OAuth env vars are not set (GDRIVE_CLIENT_ID, GDRIVE_CLIENT_SECRET, GDRIVE_REFRESH_TOKEN).');
    die('Backup configuration error: Google Drive OAuth credentials missing.' . PHP_EOL);
}

if (!defined('GDRIVE_CLIENT_ID'))     define('GDRIVE_CLIENT_ID',     $gdriveClientId);
if (!defined('GDRIVE_CLIENT_SECRET')) define('GDRIVE_CLIENT_SECRET', $gdriveClientSecret);
if (!defined('GDRIVE_REFRESH_TOKEN')) define('GDRIVE_REFRESH_TOKEN', $gdriveRefreshToken);

// Backup Configuration
define('BACKUP_DIR', __DIR__ . '/backups');
define('LOG_FILE', __DIR__ . '/logs/backup.log');
define('RETENTION_DAYS', 7); // Local retention before cleanup

// Ensure directories exist
if (!is_dir(BACKUP_DIR)) {
    mkdir(BACKUP_DIR, 0755, true);
}
if (!is_dir(dirname(LOG_FILE))) {
    mkdir(dirname(LOG_FILE), 0755, true);
}
