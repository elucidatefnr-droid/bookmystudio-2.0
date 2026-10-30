<?php
/**
 * StudioHub Review Model
 */

namespace App\Models;

use App\Core\Model;

class Review extends Model {
    protected string $table = 'reviews';

    public function getStudioReviews(int $studioId): array {
        $sql = "SELECT r.*, u.name as user_name, u.profile_picture as user_photo
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                WHERE r.studio_id = :sid AND r.status = 'approved'
                ORDER BY r.id DESC";
        return $this->query($sql, ['sid' => $studioId]);
    }

    public function getOwnerReviews(int $ownerId): array {
        $sql = "SELECT r.*, s.name as studio_name, u.name as user_name
                FROM reviews r
                JOIN studios s ON r.studio_id = s.id
                JOIN users u ON r.user_id = u.id
                WHERE s.owner_id = :oid
                ORDER BY r.id DESC";
        return $this->query($sql, ['oid' => $ownerId]);
    }

    public function canUserReview(int $userId, int $studioId): ?array {
        $sql = "SELECT id FROM bookings WHERE user_id = :uid AND studio_id = :sid AND status = 'completed' AND id NOT IN (SELECT booking_id FROM reviews WHERE user_id = :uid_rev AND booking_id IS NOT NULL) LIMIT 1";
        return $this->queryOne($sql, ['uid' => $userId, 'sid' => $studioId, 'uid_rev' => $userId]);
    }
}
