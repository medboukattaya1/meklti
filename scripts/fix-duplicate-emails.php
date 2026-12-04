<?php
/**
 * Fix duplicate restaurant emails caused by the old missing uniqueness check.
 *
 * Usage (DDEV):
 *   ddev exec php scripts/fix-duplicate-emails.php        -- dry run (report only)
 *   ddev exec php scripts/fix-duplicate-emails.php fix    -- apply fixes
 *
 * Strategy: for each email shared by 2+ restaurants, keep the email on the
 * most recently created restaurant and clear it on the older ones.
 */

require_once __DIR__ . '/../vendor/autoload.php';

$apply = (isset($argv[1]) && $argv[1] === 'fix');

$pdo = \app\Services\Database::pdo();

// Fetch all restaurants with a non-empty email, ordered by createdAt (oldest first)
$rows = $pdo->query("
    SELECT id, data, created_at
    FROM restaurants
    WHERE JSON_EXTRACT(data, '$.email') IS NOT NULL
      AND TRIM(JSON_UNQUOTE(JSON_EXTRACT(data, '$.email'))) <> ''
    ORDER BY created_at ASC
")->fetchAll();

if (!$rows) {
    echo "No restaurants with emails found.\n";
    exit(0);
}

// Group by lowercased email
$groups = [];
foreach ($rows as $row) {
    $doc = json_decode($row['data'], true);
    $emailVal = isset($doc['email']) ? (string) $doc['email'] : '';
    $email = mb_strtolower(trim($emailVal));
    if ($email === '') continue;
    $groups[$email][] = [
        'id' => $row['id'],
        'data' => $doc,
        'created_at' => $row['created_at'],
    ];
}

$duplicates = array_filter($groups, function($g) { return count($g) > 1; });

if (!$duplicates) {
    echo "No duplicate emails found. All good.\n";
    exit(0);
}

echo "Found " . count($duplicates) . " email(s) shared by multiple restaurants:\n\n";

foreach ($duplicates as $email => $restaurants) {
    echo "Email: $email (" . count($restaurants) . " restaurants)\n";
    usort($restaurants, function($a, $b) { return strcmp($a['created_at'], $b['created_at']); });
    // Keep the last (newest), clear the rest
    $keeper = array_pop($restaurants);
    $keeperName = isset($keeper['data']['name']) ? $keeper['data']['name'] : 'no name';
    echo "  KEEP email on: " . $keeper['id'] . " (" . $keeperName . ", created " . $keeper['created_at'] . ")\n";
    foreach ($restaurants as $dup) {
        $dupName = isset($dup['data']['name']) ? $dup['data']['name'] : 'no name';
        echo "  CLEAR email on: " . $dup['id'] . " (" . $dupName . ", created " . $dup['created_at'] . ")\n";
        if ($apply) {
            $ok = \app\Services\Database::mergeJson('restaurants', $dup['id'], ['email' => '']);
            // sync promoted columns
            \app\Services\Database::updateById('restaurants', $dup['id'], [
                'owner_id' => isset($dup['data']['ownerId']) ? $dup['data']['ownerId'] : '',
                'slug' => isset($dup['data']['slug']) ? $dup['data']['slug'] : '',
                'published' => !empty($dup['data']['published']) ? 1 : 0,
            ]);
            echo "    " . ($ok ? "cleared\n" : "FAILED\n");
        }
    }
    echo "\n";
}

if (!$apply) {
    echo "DRY RUN only. Re-run with 'fix' to apply: php scripts/fix-duplicate-emails.php fix\n";
} else {
    echo "Done. Duplicate emails have been cleared.\n";
}