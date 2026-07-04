<?php
/**
 * Lightweight .env file loader.
 * Reads <ROOT>/.env and populates $_ENV / putenv() for every non-comment line.
 * Must be required BEFORE any getenv() call.
 */
(function () {
    $envFile = dirname(__DIR__) . '/.env';
    
    // Fallback for live shared hosting server (security)
    if (!file_exists($envFile)) {
        // Try one level above document root
        $envFile = dirname(dirname(__DIR__)) . '../envs/construction.env';
        
        if (!file_exists($envFile)) {
            // Try another variation specifically for cPanel standard setups (e.g., /home/user/envs)
            $envFile = dirname(dirname(dirname(__DIR__))) . '../envs/construction.env';
        }
    }

    if (!file_exists($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue; // skip blanks and comments
        }
        if (strpos($line, '=') === false) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        $name  = trim($name);
        $value = trim($value);
        // Strip optional surrounding quotes
        if (preg_match('/^"(.*)"$/s', $value, $m) || preg_match("/^'(.*)'$/s", $value, $m)) {
            $value = $m[1];
        }
        // Only set if not already present in the environment
        if ($name !== '' && getenv($name) === false) {
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
})();
