<?php
require '/var/www/html/config/app.php';
require APP_PATH . '/Services/JsonStorage.php';
require APP_PATH . '/Services/AuthService.php';
try {
    Database::pdo()->query('SELECT 1');
    echo "DB OK\n";
} catch (Throwable $e) {
    echo "DB FAIL: " . $e->getMessage() . "\n";
}
echo 'host=[' . (getenv('DB_HOST') ?: 'db') . ']' . PHP_EOL;
echo 'ext pdo_mysql: ' . (extension_loaded('pdo_mysql') ? 'yes' : 'NO') . PHP_EOL;
// exercise insert/update/delete on users (like AuthService does)
$users = new JsonStorage('users.json');
$ok = $users->insert(['id' => 'test_dbprobe', 'role' => 'owner', 'name' => 'Probe', 'email' => 'probe@meklti.test', 'phone' => '', 'password' => 'x', 'invitationId' => null, 'createdAt' => gmdate('c')]);
echo 'insert: ' . ($ok ? 'ok' : 'FAILED') . PHP_EOL;
$ok = $users->update('test_dbprobe', ['name' => 'Probe2']);
echo 'update: ' . ($ok ? 'ok' : 'FAILED') . PHP_EOL;
echo 'find after update: ' . ($users->find('test_dbprobe')['name'] ?? 'MISSING') . PHP_EOL;
echo 'delete: ' . ($users->delete('test_dbprobe') ? 'ok' : 'FAILED') . PHP_EOL;
