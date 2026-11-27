<?php

namespace App\Controllers;

use App\Core\CookieVisitAnalytics;

final class CookieAnalyticsController {
    public function recordVisit(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false]);
            return;
        }
        if (($_COOKIE['bms_analytics_consent'] ?? '') !== 'accepted') {
            http_response_code(403);
            echo json_encode(['success' => false]);
            return;
        }

        $visitToken = (string)($_COOKIE['bms_visit_session'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $visitToken)) {
            $visitToken = bin2hex(random_bytes(16));
            $cookiePath = '/' . trim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/');
            $cookiePath = $cookiePath === '/' ? '/' : $cookiePath . '/';
            setcookie('bms_visit_session', $visitToken, [
                'expires' => 0,
                'path' => $cookiePath,
                'secure' => !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        CookieVisitAnalytics::record($visitToken);
        echo json_encode(['success' => true]);
    }
}
