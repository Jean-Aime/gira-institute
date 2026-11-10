<?php

declare(strict_types=1);

/**
 * Application configuration.
 *
 * Secrets are read from backend/.env (never committed). The database schema is
 * the institution's existing `gira_elearning` database; see
 * backend/database/README.md for the migration policy.
 */

function load_env_file(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[0] === $value[-1]) {
            $value = substr($value, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false ? $default : (string) $value;
}

function env_bool(string $key, bool $default = false): bool
{
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
}

load_env_file(dirname(__DIR__) . '/.env');
@mkdir(dirname(__DIR__) . '/storage/uploads/public', 0775, true);
@mkdir(dirname(__DIR__) . '/storage/logs', 0775, true);

define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', APP_ENV !== 'production');
define('APP_URL', rtrim(env('APP_URL', 'http://localhost:5173'), '/'));
define('SESSION_NAME', env('SESSION_NAME', 'gira_session'));
define('SESSION_LIFETIME', (int) env('SESSION_LIFETIME', '7200'));
define('SESSION_SECURE', env_bool('SESSION_SECURE', false));
define('STORAGE_PATH', dirname(__DIR__) . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('UPLOAD_MAX_MB', max(1, (int) env('UPLOAD_MAX_MB', '10')));
define('DB_DSN', sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    env('DB_HOST', '127.0.0.1'),
    env('DB_PORT', '3306'),
    env('DB_NAME', 'gira_elearning')
));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Kigali'));

// API errors are JSON; log PHP warnings instead of printing them into responses.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
error_reporting(E_ALL);
