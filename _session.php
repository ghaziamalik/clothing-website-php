<?php

function load_env_file(string $path): array {
    if (!file_exists($path)) return [];
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return [];

    $env = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $pos = strpos($line, '=');
        if ($pos === false) continue;
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        $env[$key] = $val;
    }
    return $env;
}

function env(string $key, ?string $default = null): ?string {
    static $loaded = null;
    static $loaded_mtime = null;
    $envPath = __DIR__ . '/../config/.env';
    $mtime = file_exists($envPath) ? filemtime($envPath) : null;

    // Reload if first time OR file changed (useful in dev server).
    if ($loaded === null || $loaded_mtime !== $mtime) {
        $loaded = load_env_file($envPath);
        $loaded_mtime = $mtime;
        // allow environment vars to override file
        foreach ($_ENV as $k => $v) $loaded[$k] = (string)$v;
        foreach ($_SERVER as $k => $v) {
            if (is_string($v) && str_starts_with($k, 'DB_')) $loaded[$k] = $v;
            if ($k === 'ALLOWED_ORIGIN' && is_string($v)) $loaded[$k] = $v;
        }
    }
    return $loaded[$key] ?? $default;
}

