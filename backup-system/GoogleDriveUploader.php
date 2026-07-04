<?php
/**
 * Standalone Google Drive Uploader for PHP (No Composer Required)
 * Supports both Service Accounts (JWT) and Personal Accounts (OAuth2 Refresh Token).
 */

class GoogleDriveUploader {
    private $email;
    private $privateKey;
    private $clientId;
    private $clientSecret;
    private $refreshToken;
    private $accessToken;

    public function __construct($config = []) {
        // Option 1: Service Account via JSON file
        if (isset($config['credentials_path']) && file_exists($config['credentials_path'])) {
            $credentials = json_decode(file_get_contents($config['credentials_path']), true);
            if ($credentials) {
                $this->email = $credentials['client_email'] ?? null;
                $this->privateKey = $credentials['private_key'] ?? null;
            }
        }

        // Option 2: OAuth2 Refresh Token (Personal Accounts)
        $this->clientId = $config['client_id'] ?? (defined('GDRIVE_CLIENT_ID') ? GDRIVE_CLIENT_ID : null);
        $this->clientSecret = $config['client_secret'] ?? (defined('GDRIVE_CLIENT_SECRET') ? GDRIVE_CLIENT_SECRET : null);
        $this->refreshToken = $config['refresh_token'] ?? (defined('GDRIVE_REFRESH_TOKEN') ? GDRIVE_REFRESH_TOKEN : null);
    }

    /**
     * Authenticate using available credentials
     */
    private function authenticate() {
        if (!empty($this->clientId) && !empty($this->clientSecret) && !empty($this->refreshToken)) {
            if (function_exists('log_message')) log_message("Authenticating via OAuth2 Refresh Token (Personal Account)...");
            $this->authenticateOAuth2();
        } elseif (!empty($this->email) && !empty($this->privateKey)) {
            if (function_exists('log_message')) log_message("Authenticating via Service Account (JWT)...");
            $this->authenticateServiceAccount();
        } else {
            $error = "Missing authentication credentials. Please set GDRIVE_CLIENT_ID, GDRIVE_CLIENT_SECRET, and GDRIVE_REFRESH_TOKEN in config.php for personal accounts.";
            if (function_exists('log_message')) log_message($error, 'ERROR');
            throw new Exception($error);
        }
    }

    /**
     * OAuth2 Refresh Token flow
     */
    private function authenticateOAuth2() {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $this->refreshToken,
            'grant_type' => 'refresh_token'
        ]));

        $response = curl_exec($ch);
        $data = json_decode($response, true);
        curl_close($ch);

        if (isset($data['access_token'])) {
            $this->accessToken = $data['access_token'];
        } else {
            throw new Exception("OAuth2 Auth Failed: " . ($data['error_description'] ?? $response));
        }
    }

    /**
     * Service Account JWT flow
     */
    private function authenticateServiceAccount() {
        $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
        $now = time();
        $payload = json_encode([
            'iss' => $this->email,
            'scope' => 'https://www.googleapis.com/auth/drive.file',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600
        ]);

        $base64UrlHeader = $this->base64UrlEncode($header);
        $base64UrlPayload = $this->base64UrlEncode($payload);

        $signature = '';
        if (!openssl_sign($base64UrlHeader . "." . $base64UrlPayload, $signature, $this->privateKey, OPENSSL_ALGO_SHA256)) {
            throw new Exception("Signing failed: " . openssl_error_string());
        }
        $base64UrlSignature = $this->base64UrlEncode($signature);

        $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt
        ]));

        $response = curl_exec($ch);
        $data = json_decode($response, true);
        curl_close($ch);

        if (isset($data['access_token'])) {
            $this->accessToken = $data['access_token'];
        } else {
            throw new Exception("Service Account Auth Failed: " . ($data['error_description'] ?? $response));
        }
    }

    private function base64UrlEncode($data) {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }

    /**
     * Upload a file to Google Drive
     */
    public function upload($filePath, $fileName, $folderId = null) {
        if (!$this->accessToken) {
            $this->authenticate();
        }

        $metadata = ['name' => $fileName];
        if ($folderId) {
            $metadata['parents'] = [$folderId];
        }

        $boundary = '-------' . md5(time());
        $content = "--$boundary\r\n";
        $content .= "Content-Type: application/json; charset=UTF-8\r\n\r\n";
        $content .= json_encode($metadata) . "\r\n";
        $content .= "--$boundary\r\n";
        $content .= "Content-Type: application/x-sql\r\n\r\n";
        $content .= file_get_contents($filePath) . "\r\n";
        $content .= "--$boundary--";

        $ch = curl_init('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken,
            'Content-Type: multipart/related; boundary=' . $boundary,
            'Content-Length: ' . strlen($content)
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $content);

        $response = curl_exec($ch);
        $data = json_decode($response, true);
        curl_close($ch);

        if (isset($data['id'])) {
            return $data['id'];
        } else {
            throw new Exception("Upload failed: " . ($data['error']['message'] ?? $response));
        }
    }
}
