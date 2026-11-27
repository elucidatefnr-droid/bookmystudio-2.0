<?php
/**
 * StudioHub OTP Authentication & Security Helper
 * Handles cryptographic generation, secure storage, rate limiting, and verification of OTPs.
 */

namespace App\Helpers;

use App\Core\Database;
use PDO;

class OtpHelper {

    const EXPIRY_SECONDS = 600; // 10 minutes
    const MAX_ATTEMPTS   = 5;

    /**
     * Generate a new secure 6-digit numeric OTP and store in DB
     */
    public static function generate(int $userId, string $email): string {
        $code = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        $expiresAt = date('Y-m-d H:i:s', time() + self::EXPIRY_SECONDS);

        try {
            $db = Database::getInstance();

            // Clear previous OTPs for this user
            $del = $db->prepare("DELETE FROM login_otps WHERE user_id = :uid OR email = :email");
            $del->execute(['uid' => $userId, 'email' => $email]);

            // Insert new OTP record
            $ins = $db->prepare("INSERT INTO login_otps (user_id, email, otp_hash, attempts, max_attempts, expires_at) 
                                 VALUES (:uid, :email, :hash, 0, :max_att, :exp)");
            $ins->execute([
                'uid'     => $userId,
                'email'   => $email,
                'hash'    => $hash,
                'max_att' => self::MAX_ATTEMPTS,
                'exp'     => $expiresAt
            ]);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Could not start OTP verification. Please try again.', 0, $e);
        }

        return $code;
    }

    /**
     * Verify submitted OTP against stored hash
     */
    public static function verify(int $userId, string $code): array {
        $cleanCode = trim(preg_replace('/\s+/', '', $code));

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM login_otps WHERE user_id = :uid ORDER BY id DESC LIMIT 1");
            $stmt->execute(['uid' => $userId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                return [
                    'success' => false,
                    'message' => 'No active OTP verification session found. Please log in again.'
                ];
            }

            // Check expiry
            if (strtotime($record['expires_at']) < time()) {
                self::clear($userId);
                return [
                    'success' => false,
                    'message' => 'OTP has expired. Please sign in again to request a new code.'
                ];
            }

            // Check max attempts
            $attempts = (int)$record['attempts'];
            $maxAttempts = (int)($record['max_attempts'] ?: self::MAX_ATTEMPTS);

            if ($attempts >= $maxAttempts) {
                self::clear($userId);
                return [
                    'success' => false,
                    'message' => 'Too many failed attempts. For your security, this code was invalidated. Please log in again.'
                ];
            }

            // Verify hash
            $isValid = password_verify($cleanCode, $record['otp_hash']);

            if ($isValid) {
                // Correct OTP: wipe record
                self::clear($userId);
                return [
                    'success' => true,
                    'message' => 'Verification successful.'
                ];
            } else {
                // Increment failed attempts
                $newAttempts = $attempts + 1;
                $remaining = max(0, $maxAttempts - $newAttempts);

                if ($remaining <= 0) {
                    self::clear($userId);
                    return [
                        'success' => false,
                        'message' => 'Too many incorrect attempts. Login session invalidated. Please log in again.'
                    ];
                }

                $up = $db->prepare("UPDATE login_otps SET attempts = :att WHERE id = :id");
                $up->execute(['att' => $newAttempts, 'id' => $record['id']]);

                return [
                    'success' => false,
                    'message' => "Invalid verification code. You have {$remaining} attempt(s) remaining.",
                    'remaining_attempts' => $remaining
                ];
            }

        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'An error occurred during verification. Please try again.'
            ];
        }
    }

    /**
     * Clear OTP records for a user
     */
    public static function clear(int $userId): void {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("DELETE FROM login_otps WHERE user_id = :uid");
            $stmt->execute(['uid' => $userId]);
        } catch (Exception $e) {
            // Ignore
        }
    }
}
