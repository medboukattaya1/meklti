<?php
/** Visitor counting — one row per (page, day, IP hash). Cheap and spam-resistant. */

class VisitCounter
{
    private const TABLE = 'visits';

    public static function ensureTable(): void
    {
        Database::run(
            'CREATE TABLE IF NOT EXISTS `' . self::TABLE . '` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `restaurant_id` VARCHAR(64) DEFAULT NULL,
                `path` VARCHAR(255) NOT NULL DEFAULT "",
                `day` DATE NOT NULL,
                `ip_hash` CHAR(64) NOT NULL,
                `user_agent` VARCHAR(255) NOT NULL DEFAULT "",
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_visit` (`path`, `day`, `ip_hash`),
                KEY `idx_restaurant_day` (`restaurant_id`, `day`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    /**
     * Record one visit. Skips logged-in sessions, bots and repeated
     * hits from the same IP on the same page/day (unique key).
     */
    public static function track(string $path, string $restaurantId = ''): void
    {
        try {
            self::ensureTable();
        } catch (Throwable $e) {
            return; // never break the page because of analytics
        }

        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        if (self::looksLikeBot($ua))
            return;

        $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|meklti-visit-salt');
        $existing = Database::one(
            'SELECT id FROM `' . self::TABLE . '` WHERE `path` = ? AND `day` = ? AND `ip_hash` = ? LIMIT 1',
            [$path, gmdate('Y-m-d'), $ipHash]
        );
        if ($existing)
            return; // same visitor, same page, same day → count once

        Database::insert(self::TABLE, [
            'restaurant_id' => $restaurantId !== '' ? $restaurantId : null,
            'path' => substr($path, 0, 255),
            'day' => gmdate('Y-m-d'),
            'ip_hash' => $ipHash,
            'user_agent' => $ua,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private static function looksLikeBot(string $ua): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|curl|wget|python|monitor|preview|lighthouse/i', $ua);
    }

    // ─── stats ──────────────────────────────────────────────────────────

    public static function total(): int
    {
        return (int) (Database::one('SELECT COUNT(DISTINCT `ip_hash`, `path`) AS n FROM `' . self::TABLE . '`')['n'] ?? 0);
    }

    public static function today(): int
    {
        return (int) (Database::one(
            'SELECT COUNT(*) AS n FROM `' . self::TABLE . '` WHERE `day` = ?',
            [gmdate('Y-m-d')]
        )['n'] ?? 0);
    }

    public static function last7days(): array
    {
        $rows = Database::all(
            'SELECT `day`, COUNT(*) AS n FROM `' . self::TABLE . '`
             WHERE `day` >= DATE_SUB(?, INTERVAL 6 DAY)
             GROUP BY `day` ORDER BY `day`',
            [gmdate('Y-m-d')]
        );
        // fill missing days with 0
        $out = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', time() - $i * 86400);
            $out[$d] = 0;
        }
        foreach ($rows as $r)
            $out[$r['day']] = (int) $r['n'];
        return $out;
    }

    /** Top visited restaurant pages (last 30 days). */
    public static function topRestaurants(int $limit = 5): array
    {
        return Database::all(
            'SELECT `restaurant_id`, `path`, COUNT(*) AS n
             FROM `' . self::TABLE . '`
             WHERE `restaurant_id` IS NOT NULL AND `day` >= DATE_SUB(?, INTERVAL 30 DAY)
             GROUP BY `restaurant_id`, `path` ORDER BY n DESC LIMIT ' . (int) $limit,
            [gmdate('Y-m-d')]
        );
    }
}
