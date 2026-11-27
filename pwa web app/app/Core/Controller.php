<?php
/**
 * StudioHub Base Controller
 */

namespace App\Core;

abstract class Controller {

    protected function view(string $viewPath, array $data = [], string $layout = 'layouts/header'): void {
        extract($data);
        
        // Pass common layout variables
        $currentUser = Auth::user();
        $csrfToken = CSRF::generateToken();
        $csrfField = CSRF::field();
        $flashSuccess = Session::getFlash('success');
        $flashError = Session::getFlash('error');
        $flashInfo = Session::getFlash('info');

        // Include Header/Sidebar layout
        $headerPath = __DIR__ . "/../Views/{$layout}.php";
        if (file_exists($headerPath)) {
            require $headerPath;
        }

        // Include View
        $targetView = __DIR__ . "/../Views/{$viewPath}.php";
        if (file_exists($targetView)) {
            require $targetView;
        } else {
            echo "<div class='alert alert-danger'>View file [{$viewPath}] not found.</div>";
        }

        // Determine footer: dashboard layouts use dashboard-footer, public use footer
        if ($layout === 'layouts/owner-sidebar' || $layout === 'layouts/admin-sidebar') {
            $footerPath = __DIR__ . "/../Views/layouts/dashboard-footer.php";
        } elseif ($layout === 'layouts/plain') {
            $footerPath = null;
        } elseif (str_starts_with($layout, 'layouts/')) {
            $footerPath = __DIR__ . "/../Views/layouts/footer.php";
        } else {
            $footerPath = null;
        }

        if ($footerPath && file_exists($footerPath)) {
            require $footerPath;
        }
    }

    protected function json(array $data, int $statusCode = 200): void {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $url): void {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $basePath = parse_url(APP_URL, PHP_URL_PATH) ?: '';
            $basePath = '/' . trim($basePath, '/');
            if ($basePath === '/') $basePath = '';
            $url = $basePath . $url;
        }
        header("Location: " . $url);
        exit;
    }

    protected function sanitize(mixed $data): mixed {
        if (is_array($data)) {
            return array_map([$this, 'sanitize'], $data);
        }
        return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
    }
}
