<?php
/**
 * StudioHub CSRF Protection Helper
 */

namespace App\Core;

class CSRF {
    public static function generateToken(): string {
        Session::start();
        if (!Session::has(CSRF_TOKEN_KEY)) {
            $token = bin2hex(random_bytes(32));
            Session::set(CSRF_TOKEN_KEY, $token);
        }
        return Session::get(CSRF_TOKEN_KEY);
    }

    public static function validateToken(?string $token): bool {
        Session::start();
        $stored = Session::get(CSRF_TOKEN_KEY);
        if (!$stored || !$token) {
            return false;
        }
        return hash_equals($stored, $token);
    }

    public static function field(): string {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}
