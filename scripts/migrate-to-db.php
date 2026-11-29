<?php
/**
 * migrate-to-db.php — import the legacy storage/*.json collections into MariaDB
 * and create the schema. Safe to re-run: tables are only created if missing and
 * rows are skipped if their id already exists.
 *
 * Usage (inside the web container):  ddev exec php scripts/migrate-to-db.php
 */
require_once dirname(__DIR__) . '/config/app.php';

const TABLES = [
    'users' => 'users.json',
    'restaurants' => 'restaurants.json',
    'categories' => 'categories.json',
    'menu_items' => 'menu_items.json',
    'invitations' => 'invitations.json',
    'settings' => 'settings.json',
];

$pdo = Database::pdo();
$pdo->exec("SET NAMES utf8mb4");

// 1. Schema
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(64) PRIMARY KEY,
    email VARCHAR(191) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'owner',
    data JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS restaurants (
    id VARCHAR(64) PRIMARY KEY,
    owner_id VARCHAR(64) NOT NULL,
    slug VARCHAR(191) NOT NULL,
    published TINYINT(1) NOT NULL DEFAULT 0,
    data JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_restaurants_slug (slug),
    KEY idx_restaurants_owner (owner_id),
    KEY idx_restaurants_published (published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS categories (
    id VARCHAR(64) PRIMARY KEY,
    restaurant_id VARCHAR(64) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    data JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_categories_restaurant (restaurant_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS menu_items (
    id VARCHAR(64) PRIMARY KEY,
    restaurant_id VARCHAR(64) NOT NULL,
    category_id VARCHAR(64) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    available TINYINT(1) NOT NULL DEFAULT 1,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    data JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_items_restaurant (restaurant_id, sort_order),
    KEY idx_items_category (category_id),
    CONSTRAINT fk_items_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS invitations (
    id VARCHAR(64) PRIMARY KEY,
    token VARCHAR(64) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    expires_at DATETIME NULL,
    data JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_invitations_token (token),
    KEY idx_invitations_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS settings (
    id VARCHAR(64) PRIMARY KEY,
    data JSON NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
    id VARCHAR(64) PRIMARY KEY,
    data JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_contact_messages_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
    email VARCHAR(191) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempts_email (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

echo "Schema OK.\n";

// 2. Data
$imported = 0;
$skipped = 0;
foreach (TABLES as $table => $file) {
    $path = STORAGE_PATH . '/' . $file;
    if (!is_file($path)) {
        echo "  - {$file}: not found, skipped\n";
        continue;
    }
    $raw = file_get_contents($path);
    $rows = json_decode((string) $raw, true);
    if (!is_array($rows) || $rows === []) {
        echo "  - {$file}: empty\n";
        continue;
    }
    foreach ($rows as $row) {
        if (!isset($row['id'])) {
            $skipped++;
            continue;
        }
        $exists = $pdo->prepare("SELECT id FROM `{$table}` WHERE id = ?");
        $exists->execute([$row['id']]);
        if ($exists->fetch()) {
            $skipped++;
            continue;
        }
        // promoted columns
        $cols = ['id' => $row['id']];
        if ($table === 'users') {
            $cols['email'] = mb_strtolower($row['email'] ?? '');
            $cols['role'] = $row['role'] ?? 'owner';
        } elseif ($table === 'restaurants') {
            $cols['owner_id'] = $row['ownerId'] ?? '';
            $cols['slug'] = $row['slug'] ?? '';
            $cols['published'] = !empty($row['published']) ? 1 : 0;
        } elseif ($table === 'categories') {
            $cols['restaurant_id'] = $row['restaurantId'] ?? '';
            $cols['sort_order'] = (int) ($row['order'] ?? 0);
            $cols['active'] = !empty($row['active']) ? 1 : 0;
        } elseif ($table === 'menu_items') {
            $cols['restaurant_id'] = $row['restaurantId'] ?? '';
            $cols['category_id'] = $row['categoryId'] ?? '';
            $cols['sort_order'] = (int) ($row['order'] ?? 0);
            $cols['available'] = !empty($row['available']) ? 1 : 0;
            $cols['featured'] = !empty($row['featured']) ? 1 : 0;
        } elseif ($table === 'invitations') {
            $cols['token'] = $row['token'] ?? '';
            $cols['status'] = $row['status'] ?? 'pending';
            $cols['expires_at'] = !empty($row['expiresAt']) ? gmdate('Y-m-d H:i:s', strtotime($row['expiresAt'])) : null;
        }
        $colNames = array_keys($cols);
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $colNames) . '`, `data`) VALUES ('
            . implode(', ', array_fill(0, count($colNames) + 1, '?')) . ')';
        $st = $pdo->prepare($sql);
        $st->execute([...array_values($cols), json_encode($row, JSON_UNESCAPED_UNICODE)]);
        $imported++;
    }
    echo "  - {$file}: done\n";
}

echo "Imported {$imported} rows ({$skipped} skipped/already present).\n";

// 3. Report
foreach (TABLES as $table => $file) {
    $n = $pdo->query("SELECT COUNT(*) c FROM `{$table}`")->fetch()['c'];
    echo str_pad($table, 14) . ": {$n} rows\n";
}
echo "Migration complete.\n";
