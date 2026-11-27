<?php
/**
 * StudioHub Booking Model
 */

namespace App\Models;

use App\Core\Model;

class Booking extends Model {
    protected string $table = 'bookings';

    public function generateBookingNumber(): string {
        return 'SH-' . date('Ymd') . '-' . rand(1000, 9999);
    }

    public function findMatchingPendingRequest(int $userId, int $studioId, string $date, string $startTime, string $endTime): ?array {
        return $this->queryOne(
            "SELECT id, booking_number, total_hours, final_amount, notes
             FROM bookings
             WHERE user_id = :user_id AND studio_id = :studio_id AND booking_date = :booking_date
               AND TIME_FORMAT(start_time, '%H:%i') = LEFT(:start_time, 5)
               AND TIME_FORMAT(end_time, '%H:%i') = LEFT(:end_time, 5)
               AND status = 'pending'
             ORDER BY id DESC LIMIT 1",
            [
                'user_id' => $userId,
                'studio_id' => $studioId,
                'booking_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime
            ]
        );
    }

    public function checkSlotConflict(int $studioId, string $date, string $startTime, string $endTime, ?int $excludeBookingId = null): bool {
        $sql = "SELECT COUNT(*) as cnt FROM bookings 
                WHERE studio_id = :sid AND booking_date = :bdate 
                AND status IN ('confirmed', 'completed', 'pending')
                AND ((start_time < :etime AND end_time > :stime))";
        $params = [
            'sid' => $studioId,
            'bdate' => $date,
            'stime' => $startTime,
            'etime' => $endTime
        ];
        if ($excludeBookingId) {
            $sql .= " AND id != :ex_id";
            $params['ex_id'] = $excludeBookingId;
        }

        $res = $this->queryOne($sql, $params);
        if (($res['cnt'] ?? 0) > 0) return true;

        // Also check blocked dates
        $sqlBlocked = "SELECT COUNT(*) as cnt FROM blocked_dates 
                       WHERE studio_id = :sid AND block_date = :bdate 
                       AND (start_time IS NULL OR (start_time < :etime AND end_time > :stime))";
        $resBlocked = $this->queryOne($sqlBlocked, $params);
        return ($resBlocked['cnt'] ?? 0) > 0;
    }

    public function getUserBookings(int $userId): array {
        $sql = "SELECT b.*, s.name as studio_name, s.address, s.city, s.category,
                (SELECT image_url FROM studio_images WHERE studio_id = s.id AND is_primary = 1 LIMIT 1) as primary_image
                FROM bookings b
                JOIN studios s ON b.studio_id = s.id
                WHERE b.user_id = :uid
                ORDER BY CASE
                    WHEN b.status = 'pending' THEN 0
                    WHEN b.status = 'confirmed' THEN 1
                    ELSE 2
                END, b.id DESC";
        return $this->query($sql, ['uid' => $userId]);
    }

    public function getNextUserBooking(int $userId): ?array {
        $sql = "SELECT b.*, s.name as studio_name, s.address, s.city, s.category,
                (SELECT image_url FROM studio_images WHERE studio_id = s.id AND is_primary = 1 LIMIT 1) as primary_image
                FROM bookings b
                JOIN studios s ON b.studio_id = s.id
                WHERE b.user_id = :uid AND b.booking_date >= CURRENT_DATE
                    AND b.status IN ('pending', 'confirmed')
                ORDER BY b.booking_date ASC, b.start_time ASC, b.id ASC
                LIMIT 1";
        return $this->queryOne($sql, ['uid' => $userId]);
    }

    public function getOwnerBookings(int $ownerId): array {
        $sql = "SELECT b.*, s.name as studio_name, u.name as user_name, u.email as user_email
                FROM bookings b
                JOIN studios s ON b.studio_id = s.id
                LEFT JOIN users u ON b.user_id = u.id
                WHERE s.owner_id = :oid
                ORDER BY b.id DESC";
        return $this->query($sql, ['oid' => $ownerId]);
    }

    public function getBookingDetails(int $bookingId): ?array {
        $sql = "SELECT b.*, s.name as studio_name, s.address, s.city, s.state, s.pincode, s.phone as studio_phone, s.email as studio_email,
                u.name as user_name, u.email as user_email, u.phone as user_phone,
                o.id as owner_id, o.name as owner_name, o.email as owner_email, o.phone as owner_phone
                FROM bookings b
                JOIN studios s ON b.studio_id = s.id
                JOIN users o ON s.owner_id = o.id
                LEFT JOIN users u ON b.user_id = u.id
                WHERE b.id = :id LIMIT 1";
        return $this->queryOne($sql, ['id' => $bookingId]);
    }

    public function getOwnerStats(int $ownerId): array {
        $stats = [
            'total_studios' => 0,
            'total_bookings' => 0,
            'total_revenue' => 0.00,
            'monthly_revenue' => 0.00,
            'upcoming_bookings' => 0
        ];

        $res1 = $this->queryOne("SELECT COUNT(*) as cnt FROM studios WHERE owner_id = :oid AND deleted_at IS NULL", ['oid' => $ownerId]);
        $stats['total_studios'] = $res1['cnt'] ?? 0;

        $res2 = $this->queryOne("SELECT COUNT(*) as cnt, COALESCE(SUM(CASE WHEN b.payment_status = 'paid' THEN b.final_amount ELSE 0 END), 0) as rev FROM bookings b JOIN studios s ON b.studio_id = s.id WHERE s.owner_id = :oid", ['oid' => $ownerId]);
        $stats['total_bookings'] = $res2['cnt'] ?? 0;
        $stats['total_revenue'] = (float)($res2['rev'] ?? 0);

        $res3 = $this->queryOne("SELECT COALESCE(SUM(final_amount), 0) as rev FROM bookings b JOIN studios s ON b.studio_id = s.id WHERE s.owner_id = :oid AND b.payment_status = 'paid' AND MONTH(b.created_at) = MONTH(CURRENT_DATE) AND YEAR(b.created_at) = YEAR(CURRENT_DATE)", ['oid' => $ownerId]);
        $stats['monthly_revenue'] = (float)($res3['rev'] ?? 0);

        $res4 = $this->queryOne("SELECT COUNT(*) as cnt FROM bookings b JOIN studios s ON b.studio_id = s.id WHERE s.owner_id = :oid AND b.booking_date >= CURRENT_DATE AND b.status = 'confirmed'", ['oid' => $ownerId]);
        $stats['upcoming_bookings'] = $res4['cnt'] ?? 0;

        return $stats;
    }

    public function getAdminStats(): array {
        return [
            'total_users' => $this->queryOne("SELECT COUNT(*) as cnt FROM users WHERE role = 'user'")['cnt'] ?? 0,
            'total_owners' => $this->queryOne("SELECT COUNT(*) as cnt FROM users WHERE role = 'owner'")['cnt'] ?? 0,
            'total_studios' => $this->queryOne("SELECT COUNT(*) as cnt FROM studios WHERE deleted_at IS NULL")['cnt'] ?? 0,
            'total_bookings' => $this->queryOne("SELECT COUNT(*) as cnt FROM bookings")['cnt'] ?? 0,
            'total_revenue' => (float)($this->queryOne("SELECT COALESCE(SUM(final_amount), 0) as rev FROM bookings WHERE payment_status = 'paid'")['rev'] ?? 0),
            'active_listings' => $this->queryOne("SELECT COUNT(*) as cnt FROM studios WHERE status = 'active' AND is_approved = 1 AND deleted_at IS NULL")['cnt'] ?? 0,
        ];
    }
}
