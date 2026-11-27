<?php
/**
 * StudioHub Notification Model
 */

namespace App\Models;

use App\Core\Model;

class Notification extends Model {
    protected string $table = 'notifications';

    public function getUserNotifications(int $userId): array {
        return $this->query("SELECT * FROM notifications WHERE user_id = :uid ORDER BY id DESC LIMIT 20", ['uid' => $userId]);
    }

    public function getUnreadCount(int $userId): int {
        $res = $this->queryOne("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = :uid AND is_read = 0", ['uid' => $userId]);
        return (int)($res['cnt'] ?? 0);
    }

    public function markAllAsRead(int $userId): void {
        $this->execute("UPDATE notifications SET is_read = 1 WHERE user_id = :uid", ['uid' => $userId]);
    }

    public static function createNotification(int $userId, string $title, string $message, ?string $link = null, string $type = 'info'): void {
        $model = new self();
        $model->create([
            'user_id' => $userId,
            'title'   => $title,
            'message' => $message,
            'link'    => $link,
            'type'    => $type
        ]);
    }
}
