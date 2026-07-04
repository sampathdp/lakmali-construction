<?php
/**
 * Helper script to generate OAuth2 Refresh Token for Google Drive Backup
 * Run this script in your browser to get your REFRESH_TOKEN.
 */

require_once __DIR__ . '/config.php';
require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/classes/User.php';

session_start();

// App-level auth: this script must never be reachable by anyone but a logged-in
// system admin. Previously relied solely on .htaccess blocking /backup-system/,
// which has no effect if AllowOverride is ever disabled or the server migrates
// away from Apache — this check is defense-in-depth on top of that.
if (empty($_SESSION['id']) || empty($_SESSION['role_id']) || (int)$_SESSION['role_id'] !== 1) {
    http_response_code(403);
    die('<h1>403 Forbidden</h1><p>You must be logged in as a system administrator to run this setup tool.</p>');
}

$clientId = GDRIVE_CLIENT_ID;
$clientSecret = GDRIVE_CLIENT_SECRET;
$redirectUri = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[PHP_SELF]";

if (empty($clientId) || empty($clientSecret)) {
    die("<h2>Error: CLIENT_ID and CLIENT_SECRET must be set in config.php first.</h2>");
}

// Step 1: Redirect to Google
if (!isset($_GET['code'])) {
    $authUrl = "https://accounts.google.com/o/oauth2/v2/auth?" . http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'https://www.googleapis.com/auth/drive.file',
        'access_type' => 'offline',
        'prompt' => 'consent' // Forces refresh token generation
    ]);
    echo "<h1>Google Drive API - OAuth2 Setup</h1>";
    echo "<p>Click the link below to authorize the application:</p>";
    echo "<a href='$authUrl' style='padding: 10px 20px; background: #4285f4; color: white; text-decoration: none; border-radius: 5px;'>Authorize Google Drive</a>";
    exit;
}

// Step 2: Exchange Code for Refresh Token
$code = $_GET['code'];
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => $redirectUri,
    'code' => $code,
    'grant_type' => 'authorization_code'
]));

$response = curl_exec($ch);
$data = json_decode($response, true);
curl_close($ch);

if (isset($data['refresh_token'])) {
    echo "<h1>Success!</h1>";
    echo "<p>Your Refresh Token is below. Add this to your <code>config.php</code> or environment variables:</p>";
    echo "<textarea style='width: 100%; height: 60px; padding: 10px; font-family: monospace; font-size: 1.2rem;'>" . $data['refresh_token'] . "</textarea>";
    echo "<p><strong>Important:</strong> Keep this token secret. Do not share it.</p>";
} else {
    echo "<h1>Error</h1>";
    echo "<p>Failed to get refresh token. Response from Google:</p>";
    echo "<pre>" . print_r($data, true) . "</pre>";
}
