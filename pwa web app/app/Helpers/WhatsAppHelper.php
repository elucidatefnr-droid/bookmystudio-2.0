<?php
/**
 * Helpers for creating WhatsApp click-to-chat links.
 */

namespace App\Helpers;

class WhatsAppHelper {
    /**
     * Return an international-format number suitable for wa.me, or null if invalid.
     * Ten-digit local numbers are treated as Indian numbers, matching the app's INR market.
     */
    public static function normalizeNumber(string $phone): ?string {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '91' . substr($digits, 1);
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    public static function createLink(string $phone, string $message): ?string {
        $number = self::normalizeNumber($phone);
        if ($number === null) return null;

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
    }
}
