<?php
/**
 * Diagnostic page — shows PHP/server info, which DB branch is active,
 * a live connection test and table presence. DELETE THIS FILE once
 * the issue is resolved (it reveals details about the environment).
 *
 * Usage: https://your-domain/diag.php?key=CHANGEME
 * Set DIAG_KEY below (or the DIAG_KEY env var) before uploading.
 */
$DIAG_KEY = getenv('DIAG_KEY') ?: 'CHANGEME'; // ← change this or set DIAG_KEY env var

if (!hash_equals($DIAG_KEY, (string) ($_GET['key'] ?? ''))) {
    http_response_code(403);
    exit('Forbidden — pass ?key=<DIAG_KEY>');
}

header('Content-Type: text/plain; charset=utf-8');
require __DIR__ . '/config/app.php';

$lines = [];

// ─── Server / PHP ────────────────────────────────────────────────
$lines[] = '== Server / PHP ==';
$lines[] = 'PHP version : ' . PHP_VERSION . (PHP_VERSION < 8.2 ? '   ← TOO OLD (app needs 8.2+)' : '');
$lines[] = 'SAPI        : ' . php_sapi_name();
$lines[] = 'Server soft : ' . ($_SERVER['SERVER_SOFTWARE'] ?? '(n/a)');
foreach (['pdo_mysql', 'mbstring', 'gd', 'fileinfo', 'json'] as $ext)
    $lines[] = "ext {$ext}" . str_repeat(' ', max(1, 10 - strlen($ext))) . ': ' . (extension_loaded($ext) ? 'OK' : 'MISSING ← problem');

// ─── Env detection ───────────────────────────────────────────────
$lines[] = '';
$lines[] = '== Environment detection ==';
foreach (['IS_DDEV_PROJECT', 'DDEV_PROJECT', 'DDEV_SITENAME'] as $k)
    $lines[] = "env {$k} = [" . (getenv($k) ?: '') . ']';
$ddev = is_ddev_env();
$lines[] = 'is_ddev_env = ' . var_export($ddev, true);
$lines[] = $ddev
    ? '→ will use DDEV credentials (db/db/db on host "db")'
    : '→ will use PRODUCTION credentials (mekltitn_db on localhost)';

// ─── Which creds will be used ────────────────────────────────────
$lines[] = '';
$lines[] = '== Credentials that will be used ==';
if ($ddev) {
    $lines[] = 'host=' . (getenv('DB_HOST') ?: 'db') . '  db=' . (getenv('DB_NAME') ?: 'db') . '  user=' . (getenv('DB_USER') ?: 'db');
} else {
    $lines[] = 'host=' . (getenv('PROD_DB_HOST') ?: 'localhost') . '  port=' . (getenv('PROD_DB_PORT') ?: '3306')
        . '  db=' . (getenv('PROD_DB_NAME') ?: 'mekltitn_db') . '  user=' . (getenv('PROD_DB_USER') ?: 'mekltitn_db')
        . '  pass=' . (getenv('PROD_DB_PASSWORD') !== false || getenv('PROD_DB_PASSWORD') ? '(from env)' : '(hardcoded fallback, ' . strlen('#NR7sR#E&PH0Rw9*') . ' chars)');
}

// ─── Live connection test ────────────────────────────────────────
$lines[] = '';
$lines[] = '== Connection test ==';
try {
    $pdo = Database::pdo();
    $v = Database::one('SELECT VERSION() AS v');
    $lines[] = 'CONNECTED — MySQL/MariaDB ' . $v['v'];

    $lines[] = '';
    $lines[] = '== Tables ==';
    $needed = ['users', 'restaurants', 'categories', 'menu_items', 'invitations', 'settings', 'contact_messages', 'login_attempts'];
    $missing = [];
    foreach ($needed as $t) {
        $exists = Database::one('SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$t]);
        $ok = (int) ($exists['c'] ?? 0) > 0;
        if (!$ok)
            $missing[] = $t;
        $lines[] = str_pad($t, 18) . ($ok ? 'exists' : 'MISSING ← run: php scripts/import-schema.php');
    }
    if ($missing) {
        $lines[] = '';
        $lines[] = 'Missing tables explain the login 500 — run scripts/import-schema.php.';
    } else {
        $u = (int) (Database::one('SELECT COUNT(*) AS c FROM users')['c'] ?? 0);
        $lines[] = '';
        $lines[] = "users rows: {$u}" . ($u === 0 ? '   ← no accounts; open /setup to create the admin' : '');
    }
} catch (Throwable $e) {
    $lines[] = 'CONNECTION FAILED — ' . $e->getMessage();
    $lines[] = '(details were logged to storage/logs/app.log if that dir is writable)';
}

// ─── Log file tail ───────────────────────────────────────────────
$logFile = BASE_PATH . '/storage/logs/app.log';
if (is_file($logFile)) {
    $lines[] = '';
    $lines[] = '== storage/logs/app.log (last 15 lines) ==';
    $tail = array_slice(file($logFile, FILE_IGNORE_NEW_LINES) ?: [], -15);
    foreach ($tail as $l)
        $lines[] = '  ' . $l;
} else {
    $lines[] = '';
    $lines[] = '(no storage/logs/app.log yet)';
    if (!is_writable(dirname($logFile)))
        $lines[] = 'WARNING: ' . dirname($logFile) . ' is NOT writable — chmod 775 it';
}

echo implode(PHP_EOL, $lines) . PHP_EOL;
