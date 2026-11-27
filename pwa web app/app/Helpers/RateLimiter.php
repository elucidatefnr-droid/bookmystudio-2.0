<?php
/**
 * StudioHub Rate Limiter Helper
 * Persistent IP & Key-based Rate Limiter backed by Database with Session fallback.
 */

namespace App\Helpers;

use App\Core\Database;
use App\Core\Session;
use PDO;
use Exception;

class RateLimiter {

    /** Atomic account limits for outbound map lookups; refuse work if storage fails. */
    public static function checkAtomic(string $key, int $maxAttempts, int $decaySeconds): bool {
        $now = time();
        try {
            $db = Database::getInstance();
            $insert = $db->prepare('INSERT IGNORE INTO rate_limits (rate_key, attempts, last_attempt_at, expires_at) VALUES (?, 1, ?, ?)');
            $insert->execute([$key, $now, $now + $decaySeconds]);
            if ($insert->rowCount() === 1) return true;
            $reset = $db->prepare('UPDATE rate_limits SET attempts = 1, last_attempt_at = ?, expires_at = ? WHERE rate_key = ? AND expires_at < ?');
            $reset->execute([$now, $now + $decaySeconds, $key, $now]);
            if ($reset->rowCount() === 1) return true;
            $increment = $db->prepare('UPDATE rate_limits SET attempts = attempts + 1, last_attempt_at = ? WHERE rate_key = ? AND attempts < ? AND expires_at >= ?');
            $increment->execute([$now, $key, $maxAttempts, $now]);
            return $increment->rowCount() === 1;
        } catch (\Throwable $error) {
            error_log('[MapLocation] Rate limit storage unavailable.');
            return false;
        }
    }

    /**
     * Get real client IP address
     */
    public static function getClientIp(): string {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    /**
     * Check and record an attempt.
     * Returns true if attempt is allowed, false if limit exceeded.
     */
    public static function check(string $key, int $maxAttempts = 5, int $decaySeconds = 60): bool {
        $now = time();

        try {
            $db = Database::getInstance();
            
            // Clean up old expired entries periodically (1 in 20 chance)
            if (random_int(1, 20) === 1) {
                $db->prepare("DELETE FROM rate_limits WHERE expires_at < :now")->execute(['now' => $now]);
            }

            // Look up existing rate limit key
            $stmt = $db->prepare("SELECT id, attempts, expires_at FROM rate_limits WHERE rate_key = :k LIMIT 1");
            $stmt->execute(['k' => $key]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($record) {
                if ($now > (int)$record['expires_at']) {
                    // Window expired, reset counter
                    $up = $db->prepare("UPDATE rate_limits SET attempts = 1, last_attempt_at = :last, expires_at = :exp WHERE id = :id");
                    $up->execute([
                        'last' => $now,
                        'exp'  => $now + $decaySeconds,
                        'id'   => $record['id']
                    ]);
                    return true;
                }

                $attempts = (int)$record['attempts'];
                if ($attempts >= $maxAttempts) {
                    return false;
                }

                // Increment
                $up = $db->prepare("UPDATE rate_limits SET attempts = attempts + 1, last_attempt_at = :last WHERE id = :id");
                $up->execute(['last' => $now, 'id' => $record['id']]);
                return true;
            } else {
                // Insert new key
                $ins = $db->prepare("INSERT INTO rate_limits (rate_key, attempts, last_attempt_at, expires_at) VALUES (:k, 1, :last, :exp)");
                $ins->execute([
                    'k'    => $key,
                    'last' => $now,
                    'exp'  => $now + $decaySeconds
                ]);
                return true;
            }
        } catch (Exception $e) {
            // Fallback to Session-based rate limiting if DB fails
            return self::sessionCheck($key, $maxAttempts, $decaySeconds);
        }
    }

    /**
     * Check if rate limit is exceeded without incrementing
     */
    public static function tooManyAttempts(string $key, int $maxAttempts = 5): bool {
        $now = time();

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT attempts, expires_at FROM rate_limits WHERE rate_key = :k LIMIT 1");
            $stmt->execute(['k' => $key]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($record && $now <= (int)$record['expires_at']) {
                return (int)$record['attempts'] >= $maxAttempts;
            }
            return false;
        } catch (Exception $e) {
            Session::start();
            $attempts = Session::get("rate_limit_{$key}", 0);
            $expires = Session::get("rate_limit_expires_{$key}", 0);
            return ($now <= $expires) && ($attempts >= $maxAttempts);
        }
    }

    /**
     * Seconds until key is available again
     */
    public static function availableIn(string $key): int {
        $now = time();

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT expires_at FROM rate_limits WHERE rate_key = :k LIMIT 1");
            $stmt->execute(['k' => $key]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($record) {
                $rem = (int)$record['expires_at'] - $now;
                return max(0, $rem);
            }
        } catch (Exception $e) {
            Session::start();
            $expires = Session::get("rate_limit_expires_{$key}", 0);
            return max(0, $expires - $now);
        }

        return 0;
    }

    /**
     * Clear rate limit for key
     */
    public static function clear(string $key): void {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("DELETE FROM rate_limits WHERE rate_key = :k");
            $stmt->execute(['k' => $key]);
        } catch (Exception $e) {
            // Ignore
        }

        Session::start();
        Session::remove("rate_limit_{$key}");
        Session::remove("rate_limit_expires_{$key}");
    }

    /**
     * Session-based fallback check
     */
    private static function sessionCheck(string $key, int $maxAttempts, int $decaySeconds): bool {
        Session::start();
        $attemptsKey = "rate_limit_{$key}";
        $expiresKey  = "rate_limit_expires_{$key}";

        $now = time();
        $expires = Session::get($expiresKey, 0);

        if ($now > $expires) {
            Session::set($attemptsKey, 1);
            Session::set($expiresKey, $now + $decaySeconds);
            return true;
        }

        $attempts = Session::get($attemptsKey, 0);
        if ($attempts >= $maxAttempts) {
            return false;
        }

        Session::set($attemptsKey, $attempts + 1);
        return true;
    }
}
