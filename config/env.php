<?php
/**
 * Lightweight .env file loader.
 * Reads <ROOT>/.env and populates $_ENV / putenv() for every non-comment line.
 * Must be required BEFORE any getenv() call.
 */
(function () {
    $possiblePaths = [
        dirname(__DIR__) . '/.env',
        '/home/zemimycf/envs/plastic-blangoda.env',
        '/home/zemimycf/envs/construction.env',
        dirname(dirname(__DIR__)) . '/envs/construction.env',
        dirname(dirname(__DIR__)) . '/../envs/construction.env',
        dirname(dirname(dirname(__DIR__))) . '/envs/construction.env',
        dirname(dirname(dirname(__DIR__))) . '/../envs/construction.env'
    ];
    
    $envFile = false;
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            $envFile = $path;
            break;
        }
    }

    if (!$envFile) {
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
