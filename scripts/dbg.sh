<?php
require_once __DIR__ . '/../config/app.php';
require_once HELPERS_PATH . '/UrlHelper.php';
require_once APP_PATH . '/Services/JsonStorage.php';
require_once APP_PATH . '/Services/AuthService.php';

$auth = new AuthService();
$u = $auth->findByEmail('admin@meklti.test');
// Reset the admin password to StrongPass123 (documented in README) so you can log in.
$users = new JsonStorage('users.json');
$users->update($u['id'], ['password' => password_hash('StrongPass123', PASSWORD_DEFAULT)]);
echo 'updated, now verify: ' . (password_verify('StrongPass123', $auth->findByEmail('admin@meklti.test')['password']) ? 'YES' : 'no') . "\n";
