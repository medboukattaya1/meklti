<?php
/**
 * Create/update the database schema (config/schema.sql) on the current environment.
 * Idempotent — safe to re-run. Run from the project root:
 *
 *   DDEV:    ddev exec php scripts/import-schema.php
 *   Server:  php scripts/import-schema.php
 */
require __DIR__ . '/../config/app.php';

$sql = (string) file_get_contents(__DIR__ . '/../config/schema.sql');
try {
    Database::pdo()->exec($sql);
    echo "schema OK\n";
    foreach (['users', 'restaurants', 'categories', 'menu_items', 'invitations', 'settings', 'contact_messages', 'login_attempts', 'password_resets'] as $t) {
        $c = (int) (Database::one("SELECT COUNT(*) AS c FROM `{$t}`")['c'] ?? 0);
        echo "  {$t}: {$c} rows\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'FAILED: ' . $e->getMessage() . "\n");
    exit(1);
}
