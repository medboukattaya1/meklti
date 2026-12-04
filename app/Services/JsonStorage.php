<?php
/**
 * JsonStorage — the single persistence abstraction for the app.
 *
 * Backed by MariaDB (DDEV database container) since the switch from flat JSON
 * files. Each "collection" is a table; the original document shape is preserved
 * in a `data` JSON column, with promoted columns (id, email, slug, …) for
 * indexing and fast lookups. The public API is unchanged, so callers keep
 * working as before.
 */
class JsonStorage
{
    /** @var array<string, string> collection name -> table name */
    private const TABLES = [
        'users.json' => 'users',
        'restaurants.json' => 'restaurants',
        'categories.json' => 'categories',
        'menu_items.json' => 'menu_items',
        'invitations.json' => 'invitations',
        'settings.json' => 'settings',
        'contact_messages.json' => 'contact_messages',
        'permanent_requests.json' => 'permanent_requests',
    ];

    private string $table;

    public function __construct(string $name)
    {
        $key = preg_replace('/[^a-z0-9_.-]/i', '', $name);
        if (!str_ends_with($key, '.json'))
            $key .= '.json';
        $this->table = self::TABLES[$key]
            ?? throw new InvalidArgumentException("[meklti] unknown collection '{$name}'");
    }

    // ─── Reads ───────────────────────────────────────────────────────────

    /** All rows decoded from the JSON document column. */
    public function all(): array
    {
        return array_map(
            fn($row) => json_decode($row['data'], true),
            Database::all("SELECT data FROM `{$this->table}`")
        );
    }

    public function find(string $id): ?array
    {
        $row = Database::one("SELECT data FROM `{$this->table}` WHERE id = ?", [$id]);
        return $row ? json_decode($row['data'], true) : null;
    }

    public function findWhere(callable $fn): ?array
    {
        foreach ($this->all() as $row) {
            if ($fn($row))
                return $row;
        }
        return null;
    }

    public function filter(callable $fn): array
    {
        return array_values(array_filter($this->all(), $fn));
    }

    public function count(): int
    {
        return (int) (Database::one("SELECT COUNT(*) AS c FROM `{$this->table}`")['c'] ?? 0);
    }

    // ─── Writes ──────────────────────────────────────────────────────────

    public function insert(array $row): bool
    {
        if (!isset($row['id']))
            return false;
        try {
            $columns = [
                'id' => $row['id'],
                'data' => json_encode($row, JSON_UNESCAPED_UNICODE),
            ];
            switch ($this->table) {
                case 'users':
                    $columns['email'] = mb_strtolower($row['email'] ?? '');
                    $columns['role'] = $row['role'] ?? 'owner';
                    break;
                case 'restaurants':
                    $columns['owner_id'] = $row['ownerId'] ?? '';
                    $columns['slug'] = $row['slug'] ?? '';
                    $columns['published'] = !empty($row['published']) ? 1 : 0;
                    break;
                case 'categories':
                    $columns['restaurant_id'] = $row['restaurantId'] ?? '';
                    $columns['sort_order'] = (int) ($row['order'] ?? 0);
                    $columns['active'] = !empty($row['active']) ? 1 : 0;
                    break;
                case 'menu_items':
                    $columns['restaurant_id'] = $row['restaurantId'] ?? '';
                    $columns['category_id'] = $row['categoryId'] ?? '';
                    $columns['sort_order'] = (int) ($row['order'] ?? 0);
                    $columns['available'] = !empty($row['available']) ? 1 : 0;
                    $columns['featured'] = !empty($row['featured']) ? 1 : 0;
                    break;
                case 'invitations':
                    $columns['token'] = $row['token'] ?? '';
                    $columns['status'] = $row['status'] ?? 'pending';
                    $columns['expires_at'] = !empty($row['expiresAt'])
                        ? gmdate('Y-m-d H:i:s', strtotime($row['expiresAt']))
                        : null;
                    break;
            }
            return Database::insert($this->table, $columns);
        } catch (PDOException $e) {
            error_log('[meklti] insert failed on ' . $this->table . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Keep the promoted columns in sync after insert/update so indexed lookups
     * (email, slug, restaurantId, …) stay correct.
     */
    public function syncPromoted(string $id): void
    {
        $row = $this->find($id);
        if (!$row)
            return;
        switch ($this->table) {
            case 'users':
                Database::updateById($this->table, $id, [
                    'email' => mb_strtolower($row['email'] ?? ''),
                    'role' => $row['role'] ?? 'owner',
                ]);
                break;
            case 'restaurants':
                Database::updateById($this->table, $id, [
                    'owner_id' => $row['ownerId'] ?? '',
                    'slug' => $row['slug'] ?? '',
                    'published' => !empty($row['published']) ? 1 : 0,
                ]);
                break;
            case 'categories':
                Database::updateById($this->table, $id, [
                    'restaurant_id' => $row['restaurantId'] ?? '',
                    'sort_order' => (int) ($row['order'] ?? 0),
                    'active' => !empty($row['active']) ? 1 : 0,
                ]);
                break;
            case 'menu_items':
                Database::updateById($this->table, $id, [
                    'restaurant_id' => $row['restaurantId'] ?? '',
                    'category_id' => $row['categoryId'] ?? '',
                    'sort_order' => (int) ($row['order'] ?? 0),
                    'available' => !empty($row['available']) ? 1 : 0,
                    'featured' => !empty($row['featured']) ? 1 : 0,
                ]);
                break;
            case 'invitations':
                Database::updateById($this->table, $id, [
                    'token' => $row['token'] ?? '',
                    'status' => $row['status'] ?? 'pending',
                    'expires_at' => !empty($row['expiresAt'])
                        ? gmdate('Y-m-d H:i:s', strtotime($row['expiresAt']))
                        : null,
                ]);
                break;
        }
    }

    public function update(string $id, array $changes): bool
    {
        if (!Database::one("SELECT id FROM `{$this->table}` WHERE id = ?", [$id]))
            return false;
        if (!Database::mergeJson($this->table, $id, $changes))
            return false;
        $this->syncPromoted($id);
        return true;
    }

    public function delete(string $id): bool
    {
        return Database::deleteById($this->table, $id);
    }

    public function replaceAll(array $data): bool
    {
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            Database::run("DELETE FROM `{$this->table}`");
            foreach ($data as $row) {
                if (isset($row['id']))
                    $this->insert($row);
            }
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('[meklti] replaceAll failed on ' . $this->table . ': ' . $e->getMessage());
            return false;
        }
    }

    /** Replace the whole set of records matching a predicate (used for reorder). */
    public function updateWhere(callable $fn, array $changes): bool
    {
        $changed = false;
        foreach ($this->all() as $row) {
            if ($fn($row)) {
                $this->update($row['id'], $changes);
                $changed = true;
            }
        }
        return $changed;
    }

    /** Delete every record matching a predicate. */
    public function deleteWhere(callable $fn): int
    {
        $n = 0;
        foreach ($this->all() as $row) {
            if ($fn($row) && $this->delete($row['id']))
                $n++;
        }
        return $n;
    }
}
