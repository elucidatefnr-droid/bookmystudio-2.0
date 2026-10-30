<?php
/**
 * StudioHub Coupon Model
 */

namespace App\Models;

use App\Core\Model;

class Coupon extends Model {
    protected string $table = 'coupons';

    public function validateCoupon(string $code, float $bookingAmount, int $studioId): ?array {
        $sql = "SELECT * FROM coupons 
                WHERE code = :code 
                AND is_active = 1 
                AND (valid_until IS NULL OR valid_until >= CURRENT_DATE)
                AND (studio_id IS NULL OR studio_id = :sid)
                AND times_used < usage_limit
                LIMIT 1";
        $coupon = $this->queryOne($sql, ['code' => strtoupper($code), 'sid' => $studioId]);
        if (!$coupon) return null;

        if ($bookingAmount < (float)$coupon['min_booking_amount']) {
            return null;
        }

        return $coupon;
    }

    public function incrementUsage(int $couponId): void {
        $this->execute("UPDATE coupons SET times_used = times_used + 1 WHERE id = :id", ['id' => $couponId]);
    }

    public function getOwnerCoupons(int $ownerId): array {
        return $this->query("SELECT c.*, s.name as studio_name FROM coupons c LEFT JOIN studios s ON c.studio_id = s.id WHERE c.owner_id = :oid ORDER BY c.id DESC", ['oid' => $ownerId]);
    }
}
