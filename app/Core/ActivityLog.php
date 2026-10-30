<?php
/**
 * Request-level audit trail. Request bodies and query strings are deliberately
 * excluded because they may contain credentials or personal form data.
 */

namespace App\Core;

use PDO;
use Throwable;

final class ActivityLog {
    private static bool $tableReady = false;
    private static ?array $requestError = null;

    /** Keep safe exception metadata on the current request's audit record. */
    public static function captureException(Throwable $error): void {
        self::$requestError = [
            'type' => substr(get_class($error), 0, 120),
            'location' => substr(basename($error->getFile()) . ':' . $error->getLine(), 0, 255),
        ];
    }

    public static function trackRequest(string $method, string $path): void {
        $user = Auth::user();
        $safePath = self::clean($path);
        $safePath = preg_replace('#(?<=/)[A-Za-z0-9_-]{40,}(?=/|$)#', '[redacted]', $safePath) ?? $safePath;
        $entry = [
            'user_id' => isset($user['id']) ? (int)$user['id'] : null,
            'user_role' => isset($user['role']) ? substr((string)$user['role'], 0, 20) : null,
            'method' => substr(strtoupper($method), 0, 10),
            'path' => substr($safePath, 0, 500),
            'ip_address' => self::clientIp(),
            'user_agent' => substr(self::clean((string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 500),
        ];

        register_shutdown_function(static function () use ($entry): void {
            try {
                $db = Database::getInstance();
                self::ensureTable($db);
                $activeUser = Auth::user();
                if ($entry['user_id'] === null && $activeUser) {
                    $entry['user_id'] = (int)$activeUser['id'];
                    $entry['user_role'] = substr((string)$activeUser['role'], 0, 20);
                }
                $status = http_response_code();
                $lastError = error_get_last();
                if ($lastError && in_array($lastError['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                    $status = 500;
                    self::$requestError ??= [
                        'type' => 'PHP fatal error (' . (int)$lastError['type'] . ')',
                        'location' => substr(basename((string)$lastError['file']) . ':' . (int)$lastError['line'], 0, 255),
                    ];
                }
                $status = is_int($status) && $status > 0 ? $status : 200;
                $action = ($entry['method'] === 'GET' ? 'Viewed ' : 'Submitted ') . $entry['path'];
                $stmt = $db->prepare(
                    'INSERT INTO activity_logs (user_id, user_role, action, request_method, request_path, status_code, ip_address, user_agent, error_type, error_location, created_at)
                     VALUES (:user_id, :user_role, :action, :request_method, :request_path, :status_code, :ip_address, :user_agent, :error_type, :error_location, NOW())'
                );
                $stmt->execute([
                    'user_id' => $entry['user_id'],
                    'user_role' => $entry['user_role'],
                    'action' => substr($action, 0, 255),
                    'request_method' => $entry['method'],
                    'request_path' => $entry['path'],
                    'status_code' => $status,
                    'ip_address' => $entry['ip_address'],
                    'user_agent' => $entry['user_agent'],
                    'error_type' => self::$requestError['type'] ?? null,
                    'error_location' => self::$requestError['location'] ?? null,
                ]);
            } catch (Throwable $error) {
                // An unavailable audit table must never take down the requested page.
                error_log('[ActivityLog] Could not record request (' . get_class($error) . ', code ' . (string)$error->getCode() . ').');
            }
        });
    }

    public static function ensureTable(?PDO $db = null): void {
        if (self::$tableReady) return;
        $db ??= Database::getInstance();
        $db->exec(
            "CREATE TABLE IF NOT EXISTS activity_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED DEFAULT NULL,
                user_role VARCHAR(20) DEFAULT NULL,
                action VARCHAR(255) NOT NULL,
                request_method VARCHAR(10) NOT NULL,
                request_path VARCHAR(500) NOT NULL,
                status_code SMALLINT UNSIGNED NOT NULL DEFAULT 200,
                ip_address VARCHAR(45) DEFAULT NULL,
                user_agent VARCHAR(500) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_activity_logs_created (created_at, id),
                KEY idx_activity_logs_user (user_id, created_at),
                KEY idx_activity_logs_status (status_code, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        // Upgrade installs that created the original activity_logs table before
        // diagnostic metadata was available.
        $columns = $db->query('SHOW COLUMNS FROM activity_logs')->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('error_type', $columns, true)) {
            $db->exec('ALTER TABLE activity_logs ADD COLUMN error_type VARCHAR(120) DEFAULT NULL');
        }
        if (!in_array('error_location', $columns, true)) {
            $db->exec('ALTER TABLE activity_logs ADD COLUMN error_location VARCHAR(255) DEFAULT NULL');
        }
        self::$tableReady = true;
    }

    public static function search(array $filters, int $limit, int $offset): array {
        $db = Database::getInstance();
        self::ensureTable($db);
        $where = [];
        $params = [];
        if ($filters['role'] !== '') {
            if ($filters['role'] === 'guest') $where[] = 'l.user_id IS NULL';
            else { $where[] = 'l.user_role = :role'; $params['role'] = $filters['role']; }
        }
        if ($filters['method'] !== '') { $where[] = 'l.request_method = :method'; $params['method'] = $filters['method']; }
        if ($filters['status'] === 'failed') $where[] = 'l.status_code >= 400';
        if ($filters['status'] === 'successful') $where[] = 'l.status_code < 400';
        if ($filters['q'] !== '') {
            $where[] = '(l.action LIKE :term OR l.ip_address LIKE :term OR u.name LIKE :term OR u.email LIKE :term)';
            $params['term'] = '%' . $filters['q'] . '%';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $db->prepare('SELECT COUNT(*) FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id' . $whereSql);
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $stmt = $db->prepare(
            'SELECT l.id, l.user_id, l.user_role, l.action, l.request_method, l.request_path,
                    l.status_code, l.ip_address, l.user_agent, l.error_type, l.error_location, l.created_at, u.name AS user_name, u.email AS user_email
             FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id' . $whereSql .
            ' ORDER BY l.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public static function summary(): array {
        $db = Database::getInstance();
        self::ensureTable($db);
        return $db->query(
            'SELECT COUNT(*) AS total_24h,
                    SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) AS failed_24h
             FROM activity_logs WHERE created_at >= NOW() - INTERVAL 1 DAY'
        )->fetch(PDO::FETCH_ASSOC) ?: ['total_24h' => 0, 'failed_24h' => 0];
    }

    private static function clean(string $value): string {
        return preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
    }

    private static function clientIp(): ?string {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }
}
