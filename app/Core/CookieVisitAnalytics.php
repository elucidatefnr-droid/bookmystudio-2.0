<?php
/** Anonymous, consent-based site visit counts. */

namespace App\Core;

use PDO;

final class CookieVisitAnalytics {
    private static bool $tableReady = false;

    public static function record(string $visitToken): void {
        if (!preg_match('/^[a-f0-9]{32}$/', $visitToken)) return;

        $db = Database::getInstance();
        self::ensureTable($db);
        $stmt = $db->prepare('INSERT IGNORE INTO site_visit_sessions (visit_token, visited_at) VALUES (:visit_token, NOW())');
        $stmt->execute(['visit_token' => $visitToken]);
    }

    public static function summary(): array {
        $db = Database::getInstance();
        self::ensureTable($db);
        $row = $db->query(
            'SELECT COUNT(*) AS all_time,
                    COALESCE(SUM(visited_at >= CURDATE()), 0) AS today,
                    COALESCE(SUM(visited_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)), 0) AS last_7_days,
                    COALESCE(SUM(visited_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS last_30_days
             FROM site_visit_sessions'
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'all_time' => (int)($row['all_time'] ?? 0),
            'today' => (int)($row['today'] ?? 0),
            'last_7_days' => (int)($row['last_7_days'] ?? 0),
            'last_30_days' => (int)($row['last_30_days'] ?? 0),
        ];
    }

    public static function ensureTable(?PDO $db = null): void {
        if (self::$tableReady) return;
        $db ??= Database::getInstance();
        $db->exec(
            "CREATE TABLE IF NOT EXISTS site_visit_sessions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                visit_token CHAR(32) NOT NULL,
                visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_site_visit_sessions_token (visit_token),
                KEY idx_site_visit_sessions_visited (visited_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        self::$tableReady = true;
    }
}
