<?php
/**
 * StudioHub Front Controller URL Router
 */

namespace App\Core;

use App\Core\Session;

class Router {
    private array $routes = [];

    public function get(string $path, array|callable $handler): void {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, array|callable $handler): void {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, array|callable $handler): void {
        // Escape literal URL characters while preserving named parameters.
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $path, $tokens, PREG_OFFSET_CAPTURE);
        $pattern = '';
        $offset = 0;
        foreach ($tokens[0] as $index => [$token, $position]) {
            $pattern .= preg_quote(substr($path, $offset, $position - $offset), '#');
            $pattern .= '(?P<' . $tokens[1][$index][0] . '>[^/]+)';
            $offset = $position + strlen($token);
        }
        $pattern .= preg_quote(substr($path, $offset), '#');
        $pattern = '#^' . $pattern . '$#D';
        $this->routes[] = [
            'method'  => $method,
            'path'    => $path,
            'pattern' => $pattern,
            'handler' => $handler
        ];
    }

    public function dispatch(): void {
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        // APP_URL is the canonical deployment prefix. SCRIPT_NAME can point
        // at /public/index.php after an internal rewrite and is not a reliable
        // indicator of the URL users requested.
        $basePath = '/' . trim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/');
        if ($basePath === '/') $basePath = '';
        if ($basePath !== '' && ($requestUri === $basePath || str_starts_with($requestUri, $basePath . '/'))) {
            $requestUri = substr($requestUri, strlen($basePath));
        }
        $requestUri = '/' . trim($requestUri, '/');
        if ($requestUri !== '/' && str_ends_with($requestUri, '/')) {
            $requestUri = rtrim($requestUri, '/');
        }

        // Audit every routed browser/API request. ActivityLog stores only the
        // normalized path and request metadata, never the query string/body.
        ActivityLog::trackRequest($requestMethod, $requestUri);

        // Require CSRF protection for every browser form submission. API auth
        // endpoints remain governed by their API-specific authentication flow.
        if ($requestMethod === 'POST' && !str_starts_with($requestUri, '/api/') && !CSRF::validateToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', 'Your form session expired. Please review the form and submit it again.');
            $returnPath = parse_url($_SERVER['HTTP_REFERER'] ?? '/', PHP_URL_PATH) ?: '/';
            if (!str_starts_with($returnPath, '/') || str_starts_with($returnPath, '//')) $returnPath = '/';
            if ($basePath !== '' && ($returnPath === $basePath || str_starts_with($returnPath, $basePath . '/'))) {
                $returnPath = substr($returnPath, strlen($basePath)) ?: '/';
            }
            header('Location: ' . $basePath . $returnPath, true, 303);
            exit;
        }

        // Keep account portals protected while allowing signed-in owners to browse public pages.
        if (Auth::check()) {
            $role = Auth::role();
            $isOwnerRoute = $requestUri === '/owner' || str_starts_with($requestUri, '/owner/');
            $isOwnerUtilityRoute = $requestUri === '/logout'
                || str_starts_with($requestUri, '/api/')
                || ($requestMethod === 'POST' && $requestUri === '/analytics/visit');
            if ($role === 'owner' && $requestUri === '/owner') {
                header('Location: ' . $basePath . '/owner/dashboard');
                exit;
            }
            if ($role === 'owner' && !$isOwnerRoute && !$isOwnerUtilityRoute) {
                header('Location: ' . $basePath . '/owner/dashboard');
                exit;
            }

            $isAdminRoute = $requestUri === '/admin' || str_starts_with($requestUri, '/admin/');
            if ($role === 'admin' && !$isAdminRoute && $requestUri !== '/logout') {
                header('Location: ' . $basePath . '/admin/dashboard');
                exit;
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] === $requestMethod && preg_match($route['pattern'], $requestUri, $matches)) {
                // Pass route values positionally. A two-segment route can
                // match the same URL as a one-segment route, leaving PHP with
                // an unexpected named parameter for handlers with another
                // placeholder name.
                $params = [];
                preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $route['path'], $placeholderMatches);
                foreach ($placeholderMatches[1] as $placeholder) {
                    if (array_key_exists($placeholder, $matches)) {
                        $params[] = $matches[$placeholder];
                    }
                }
                
                $handler = $route['handler'];
                if (is_callable($handler)) {
                    call_user_func_array($handler, $params);
                    return;
                }

                if (is_array($handler) && count($handler) === 2) {
                    [$class, $method] = $handler;
                    if (class_exists($class)) {
                        $controller = new $class();
                        if (method_exists($controller, $method)) {
                            call_user_func_array([$controller, $method], $params);
                            return;
                        }
                    }
                }
            }
        }

        // Handle 404 Not Found
        http_response_code(404);
        if (str_starts_with($requestUri, '/api/')) {
            header('Content-Type: application/json');
            echo json_encode(['error' => true, 'message' => 'API endpoint not found.']);
            exit;
        }

        $controller = new \App\Controllers\HomeController();
        $controller->notFound();
    }
}
