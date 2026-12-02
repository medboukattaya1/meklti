<?php
require_once __DIR__ . '/paths.php';
require_once __DIR__ . '/constants.php';

// Base URL: auto-detected, can be overridden with APP_BASE_URL env var.
function app_base_url(): string
{
    $env = getenv('APP_BASE_URL');
    if ($env) {
        return rtrim($env, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Find the public dir relative to the script, works when public is docroot or subfolder.
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
    // strip /index.php remnants
    $base = preg_replace('#/index\.php$#', '', $base);
    return $scheme . '://' . $host . $base;
}

define('BASE_URL', app_base_url());

date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');

// ─── Database (MariaDB via DDEV) ─────────────────────────────────────────
require_once APP_PATH . '/Services/Database.php';

// ─── Auto-migration (temporary) ─────────────────────────────────────────
// Creates any missing tables (e.g. password_resets) on first page load.
// REMOVE this block once the production schema is up to date.
try {
    Database::pdo()->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id VARCHAR(64) PRIMARY KEY,
        email VARCHAR(191) NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        used TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_resets_token (token_hash),
        KEY idx_resets_email (email, expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable $e) {
    error_log('[meklti] auto-migration failed: ' . $e->getMessage());
}
