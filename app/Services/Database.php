<?php
/**
 * Database — single PDO connection to the MariaDB/MySQL server.
 * Credentials come from DDEV's standard env vars (db/db/db) with safe fallbacks.
 */

class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO)
            return self::$pdo;

        $host = getenv('DB_HOST') ?: 'db';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'db';
        $user = getenv('DB_USER') ?: 'db';
        $pass = getenv('DB_PASSWORD') ?: 'db';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('[meklti] DB connection failed: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed');
        }
        return self::$pdo;
    }

    /** Run a prepared statement and return all rows. */
    public static function all(string $sql, array $params = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Run a prepared statement and return the first row (or null). */
    public static function one(string $sql, array $params = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    /** Run a prepared statement; returns true on success. */
    public static function run(string $sql, array $params = []): bool
    {
        $st = self::pdo()->prepare($sql);
        return $st->execute($params);
    }

    /** Insert helper: builds INSERT from an assoc array, returns success. */
    public static function insert(string $table, array $data): bool
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $cols) . '`) VALUES ('
            . implode(', ', array_fill(0, count($cols), '?')) . ')';
        return self::run($sql, array_values($data));
    }

    /** Update helper: builds UPDATE ... WHERE id = ? from an assoc array. */
    public static function updateById(string $table, string $id, array $changes): bool
    {
        $changes = self::filterColumns($table, $changes);
        if (!$changes)
            return true;
        $sets = [];
        foreach (array_keys($changes) as $col)
            $sets[] = '`' . $col . '` = ?';
        $params = array_values($changes);
        $params[] = $id;
        return self::run('UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE `id` = ?', $params);
    }

    /**
     * Column-JSON pattern: tables keep the original document shape in a `data`
     * JSON column plus promoted queryable columns (id + indexed fields).
     * This merges $changes into the JSON document.
     */
    public static function mergeJson(string $table, string $id, array $changes): bool
    {
        $st = self::pdo()->prepare(
            'UPDATE `' . $table . '` SET `data` = JSON_MERGE_PATCH(COALESCE(`data`, JSON_OBJECT()), ?) WHERE `id` = ?'
        );
        return $st->execute([json_encode($changes, JSON_UNESCAPED_UNICODE), $id]);
    }

    /** Insert a row following the column-JSON pattern. */
    public static function insertDoc(string $table, string $id, array $doc): bool
    {
        return self::run(
            'INSERT INTO `' . $table . '` (`id`, `data`) VALUES (?, ?)',
            [$id, json_encode($doc, JSON_UNESCAPED_UNICODE)]
        );
    }

    /** Delete by id. */
    public static function deleteById(string $table, string $id): bool
    {
        return self::run('DELETE FROM `' . $table . '` WHERE `id` = ?', [$id]);
    }

    private static function filterColumns(string $table, array $data): array
    {
        static $colsCache = [];
        if (!isset($colsCache[$table])) {
            $colsCache[$table] = array_column(
                self::pdo()->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(),
                'Field'
            );
        }
        $cols = $colsCache[$table];
        return array_filter($data, fn($k) => in_array($k, $cols, true), ARRAY_FILTER_USE_KEY);
    }
}
