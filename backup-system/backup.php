<?php
/**
 * MySQL Backup and Google Drive Upload Script
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/GoogleDriveUploader.php';




/**
 * Logging function
 */
function log_message($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents(LOG_FILE, $logEntry, FILE_APPEND);
}

/**
 * Core backup function
 * @param string $projectName Name of the project
 * @param array $config Project configuration
 * @return array Status and message
 */
function run_backup($projectName, $config) {
    try {
        $dbName = $config['db_name'];
        $dbUser = $config['db_user'];
        $dbPass = $config['db_pass'];
        $folderId = isset($config['folder_id']) ? $config['folder_id'] : GDRIVE_FOLDER_ID;

        log_message("[$projectName] Starting backup process...");

        // 1. Create MySQL Dump
        $timestamp = date('Y-m-d_H-i-s');
        $filename = "backup_" . $projectName . "_" . $dbName . "_$timestamp.sql";
        $filepath = BACKUP_DIR . DIRECTORY_SEPARATOR . $filename;

        log_message("[$projectName] Creating MySQL dump: $filename");

        // Try to find mysqldump
        $mysqldump = 'mysqldump';
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $commonPaths = [
                'C:\xampp\mysql\bin\mysqldump.exe',
                'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe',
                'C:\Program Files\MySQL\MySQL Server 5.7\bin\mysqldump.exe'
            ];
            foreach ($commonPaths as $path) {
                if (file_exists($path)) {
                    $mysqldump = '"' . $path . '"';
                    break;
                }
            }
        }

        // Build mysqldump command
        $command = sprintf(
            '%s --host=%s --user=%s --password=%s %s > %s 2>&1',
            $mysqldump,
            escapeshellarg(DB_HOST),
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($dbName),
            escapeshellarg($filepath)
        );

        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            $errorMsg = !empty($output) ? implode("\n", $output) : "Unknown error (Exit code: $returnVar). Check if mysqldump is installed and accessible.";
            throw new Exception("[$projectName] mysqldump failed: " . $errorMsg);
        }

        log_message("[$projectName] MySQL dump created successfully.");

        // 2. Upload to Google Drive
        log_message("[$projectName] Authenticating and uploading to Google Drive...");
        $uploader = new GoogleDriveUploader([
            'credentials_path' => defined('CREDENTIALS_PATH') ? CREDENTIALS_PATH : null,
            'client_id' => defined('GDRIVE_CLIENT_ID') ? GDRIVE_CLIENT_ID : null,
            'client_secret' => defined('GDRIVE_CLIENT_SECRET') ? GDRIVE_CLIENT_SECRET : null,
            'refresh_token' => defined('GDRIVE_REFRESH_TOKEN') ? GDRIVE_REFRESH_TOKEN : null
        ]);

        $fileId = $uploader->upload($filepath, $filename, $folderId);

        log_message("[$projectName] Uploaded to Google Drive. File ID: " . $fileId);

        // 3. Cleanup
        if (file_exists($filepath)) {
            unlink($filepath);
            log_message("[$projectName] Local backup file deleted successfully.");
        }

        log_message("[$projectName] Backup process completed successfully.", 'SUCCESS');
        
        return [
            'status' => 'success',
            'message' => "[$projectName] Backup created and uploaded successfully.",
            'file_id' => $fileId
        ];

    } catch (Exception $e) {
        log_message($e->getMessage(), 'ERROR');
        return [
            'status' => 'error',
            'message' => $e->getMessage()
        ];
    }
}

// Execute only when invoked from the command line — never via HTTP
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden: this script must be run from the command line.' . PHP_EOL);
}

if (php_sapi_name() === 'cli') {
    if (!defined('PROJECTS') || !is_array(PROJECTS) || empty(PROJECTS)) {
        die("ERROR: No projects defined in config.php" . PHP_EOL);
    }

    $overallSuccess = true;
    foreach (PROJECTS as $projectName => $config) {
        $result = run_backup($projectName, $config);
        if ($result['status'] === 'success') {
            echo "SUCCESS: " . $result['message'] . PHP_EOL;
        } else {
            echo "ERROR: " . $result['message'] . PHP_EOL;
            $overallSuccess = false;
        }
    }
    
    exit($overallSuccess ? 0 : 1);
}

