<?php
/**
 * StudioHub Authentication Helper & Access Control Middleware
 */

namespace App\Core;

class Auth {

    public static function user(): ?array {
        return Session::get('user_session');
    }

    public static function check(): bool {
        return self::user() !== null;
    }

    public static function id(): ?int {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function role(): ?string {
        $user = self::user();
        return $user ? $user['role'] : null;
    }

    public static function hasRole(string $role): bool {
        return self::role() === $role;
    }

    public static function login(array $userData): void {
        Session::start();
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        Session::remove(CSRF_TOKEN_KEY);
        unset($userData['password']);
        Session::set('user_session', $userData);
    }

    public static function logout(): void {
        Session::remove('user_session');
        Session::destroy();
    }

    public static function requireAuth(string $redirectUrl = '/login'): void {
        if (!self::check()) {
            $requestPath = (string)($_SERVER['REQUEST_URI'] ?? '');
            $path = parse_url($requestPath, PHP_URL_PATH);
            if (is_string($path) && str_starts_with($path, '/') && !str_starts_with($path, '//')
                && !preg_match('#^/(login|register|forgot-password|auth)(/|$)#', $path)) {
                Session::set('auth_return_to', $requestPath);
            }
            Session::setFlash('error', 'Please log in to continue.');
            header("Location: " . self::withBasePath($redirectUrl));
            exit;
        }
    }

    public static function requireRole(string|array $roles, string $redirectUrl = '/'): void {
        self::requireAuth();
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!in_array(self::role(), $allowed, true)) {
            Session::setFlash('error', 'Unauthorized access to this resource.');
            header("Location: " . self::withBasePath($redirectUrl));
            exit;
        }
    }

    private static function withBasePath(string $url): string {
        if (!str_starts_with($url, '/') || str_starts_with($url, '//')) return $url;
        $basePath = '/' . trim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/');
        if ($basePath === '/') return $url;
        return $basePath . $url;
    }
}
