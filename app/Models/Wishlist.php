<?php
/**
 * StudioHub Wishlist Model
 */

namespace App\Models;

use App\Core\Model;

class Wishlist extends Model {
    protected string $table = 'wishlists';

    public function getUserWishlist(int $userId): array {
        $sql = "SELECT w.id as wishlist_id, s.*,
                (SELECT image_url FROM studio_images WHERE studio_id = s.id AND is_primary = 1 LIMIT 1) as primary_image,
                COALESCE(AVG(r.rating), CASE WHEN s.is_verified = 1 THEN 4.5 ELSE 3.5 END) as avg_rating
                FROM wishlists w
                JOIN studios s ON w.studio_id = s.id
                LEFT JOIN reviews r ON s.id = r.studio_id AND r.status = 'approved'
                WHERE w.user_id = :uid AND s.deleted_at IS NULL AND s.is_approved = 1 AND s.status = 'active'
                GROUP BY s.id
                ORDER BY w.id DESC";
        return $this->query($sql, ['uid' => $userId]);
    }

    public function isWishlisted(int $userId, int $studioId): bool {
        $res = $this->queryOne("SELECT id FROM wishlists WHERE user_id = :uid AND studio_id = :sid LIMIT 1", ['uid' => $userId, 'sid' => $studioId]);
        return $res !== null;
    }

    public function getUserWishlistStudioIds(int $userId): array {
        $rows = $this->query('SELECT studio_id FROM wishlists WHERE user_id = :uid', ['uid' => $userId]);
        return array_map('intval', array_column($rows, 'studio_id'));
    }

    public function toggle(int $userId, int $studioId): bool {
        if ($this->isWishlisted($userId, $studioId)) {
            return $this->execute("DELETE FROM wishlists WHERE user_id = :uid AND studio_id = :sid", ['uid' => $userId, 'sid' => $studioId]);
        }
        return (bool)$this->create(['user_id' => $userId, 'studio_id' => $studioId]);
    }
}
