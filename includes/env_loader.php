<?php
// Section: Load environment variables from a local .env file (no Composer/library required)
if (!function_exists('loadEnvFile')) {
    function loadEnvFile(string $path): void
    {
        // Section: Skip silently if no .env file exists yet (e.g. fresh clone before setup)
        if (!is_readable($path)) {
            return;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);

            // Section: Skip comments and blank lines
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }

            // Section: Only process valid KEY=VALUE lines
            if (strpos($line, '=') === false) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Section: Strip surrounding quotes if the value has them
            if (strlen($value) >= 2) {
                $firstChar = $value[0];
                $lastChar = $value[strlen($value) - 1];
                if (($firstChar === '"' && $lastChar === '"') || ($firstChar === "'" && $lastChar === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Section: Do not override real server-set environment variables
            if ($key !== '' && getenv($key) === false) {
                putenv($key . '=' . $value);
            }
        }
    }
}

// Section: Load the .env file from the project root
loadEnvFile(__DIR__ . '/../.env');
