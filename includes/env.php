<?php
// Loads KEY=VALUE pairs from the project's .env file into getenv()/$_ENV,
// without requiring Composer/phpdotenv (this project has neither).

if (!function_exists('load_env')) {
    function load_env(string $path): void {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (strlen($value) >= 2 && (
                ($value[0] === '"' && $value[-1] === '"') ||
                ($value[0] === "'" && $value[-1] === "'")
            )) {
                $value = substr($value, 1, -1);
            }
            if ($name === '' || getenv($name) !== false) {
                continue; // real environment variables win over .env
            }
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
}

if (!function_exists('env')) {
    function env(string $key, $default = null) {
        $value = getenv($key);
        return $value === false ? $default : $value;
    }
}

load_env(__DIR__ . '/../.env');
