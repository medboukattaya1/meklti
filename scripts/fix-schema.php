<?php
// One-off: relax promoted-column constraints created by the first schema run,
// then resync them from the stored JSON documents.
require_once dirname(__DIR__) . '/config/app.php';
require_once APP_PATH . '/Services/JsonStorage.php';

$pdo = Database::pdo();
$alters = [
    "ALTER TABLE users MODIFY email VARCHAR(191) NULL",
    "ALTER TABLE restaurants MODIFY owner_id VARCHAR(64) NOT NULL DEFAULT ''",
    "ALTER TABLE restaurants MODIFY slug VARCHAR(191) NOT NULL DEFAULT ''",
    "ALTER TABLE menu_items MODIFY restaurant_id VARCHAR(64) NOT NULL DEFAULT ''",
    "ALTER TABLE menu_items MODIFY category_id VARCHAR(64) NOT NULL DEFAULT ''",
    "ALTER TABLE invitations MODIFY token VARCHAR(64) NOT NULL DEFAULT ''",
];
foreach ($alters as $sql) {
    try {
        $pdo->exec($sql);
        echo "OK: {$sql}\n";
    } catch (PDOException $e) {
        echo "SKIP: {$sql} — " . $e->getMessage() . "\n";
    }
}

// resync promoted columns from documents
$users = new JsonStorage('users.json');
foreach ($users->all() as $u) {
    $users->update($u['id'], []);
}
$rest = new JsonStorage('restaurants.json');
foreach ($rest->all() as $r) {
    $rest->update($r['id'], []);
}
$cats = new JsonStorage('categories.json');
foreach ($cats->all() as $c) {
    $cats->update($c['id'], []);
}
$items = new JsonStorage('menu_items.json');
foreach ($items->all() as $i) {
    $items->update($i['id'], []);
}
$invs = new JsonStorage('invitations.json');
foreach ($invs->all() as $i) {
    $invs->update($i['id'], []);
}
echo "Promoted columns resynced.\n";
