<?php
/**
 * Database — single PDO connection to the MariaDB/MySQL server.
 * On DDEV: standard ddev credentials (db/db/db via env vars).
 * Elsewhere (production server): mekltitn_db credentials, overridable via
 * PROD_DB_HOST / PROD_DB_PORT / PROD_DB_NAME / PROD_DB_USER / PROD_DB_PASSWORD env vars.
 */

/** True when running inside a DDEV container (or any DDEV-managed env). */
function is_ddev_env(): bool
{
    return getenv('IS_DDEV_PROJECT') === 'true'
        || getenv('DDEV_PROJECT') !== false
        || (is_file('/var/www/html') && getenv('DDEV_SITENAME') !== false);
}

class Database
{
    private static ?PDO $pdo = null;

    /**
     * Log to the standard error log AND to storage/logs/app.log.
     * Shared hosts often discard error_log() output, so the file copy is
     * the one you can actually read. Creates the log dir if needed.
     */
    public static function log(string $message): void
    {
        error_log('[meklti] ' . $message);
        try {
            $dir = BASE_PATH . '/storage/logs';
            if (!is_dir($dir))
                @mkdir($dir, 0775, true);
            $line = '[' . gmdate('c') . '] ' . $message . PHP_EOL;
            @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
            // Never let logging break the app.
        }
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO)
            return self::$pdo;

        // DDEV environment → its standard db/db/db credentials on host 'db'.
        // Otherwise (production/other server) → server credentials,
        // overridable via env vars.
        if (is_ddev_env()) {
            $host = getenv('DB_HOST') ?: 'db';
            $port = getenv('DB_PORT') ?: '3306';
            $name = getenv('DB_NAME') ?: 'db';
            $user = getenv('DB_USER') ?: 'db';
            $pass = getenv('DB_PASSWORD') ?: 'db';
        } else {
            $host = getenv('PROD_DB_HOST') ?: 'localhost';
            $port = getenv('PROD_DB_PORT') ?: '3306';
            $name = getenv('PROD_DB_NAME') ?: 'mekltitn_db';
            $user = getenv('PROD_DB_USER') ?: 'mekltitn_db';
            $pass = getenv('PROD_DB_PASSWORD') ?: '#NR7sR#E&PH0Rw9*';
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            self::log('DB connection failed: ' . $e->getMessage());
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
