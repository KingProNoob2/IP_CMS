<?php

namespace App;

/**
 * Router
 * 
 * Directs incoming HTTP requests (like "GET /api/novinky")
 * to the appropriate function or controller method.
 */
class Router {
    /**
     * List of all registered routes.
     * @var array<int, array{method: string, pattern: string, handler: callable}>
     */
    private array $routes = [];

    /**
     * Register a new route.
     * 
     * Example:
     * $router->add('GET', '/api/novinky/{uid}', [$controller, 'show']);
     * 
     * @param string $method HTTP Method: "GET", "POST", "PUT", "DELETE"
     * @param string $pattern URL path pattern, can include placeholders like {uid}
     * @param callable $handler Function or [$object, 'method'] to run
     * @return void
     */
    public function add(string $method, string $pattern, callable $handler): void {
        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    /**
     * Finds the route that matches the current request and runs its handler.
     * 
     * @param string $requestMethod E.g. "GET" or "POST"
     * @param string $requestUri E.g. "/api/novinky/abc-123"
     * @return void
     */
    public function dispatch(string $requestMethod, string $requestUri): void {
        // Strip query string (e.g. "/api/novinky?sort=asc" -> "/api/novinky")
        // Fallback to "/" if parse_url returns false or null on malformed URLs
        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $method = strtoupper($requestMethod);

        // Normalize trailing slash: "/api/novinky/" -> "/api/novinky"
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        $matchedPathButWrongMethod = false;

        foreach ($this->routes as $route) {
            // Turn {param} placeholders into regular expressions
            // Example: "/api/novinky/{uid}" becomes "/api/novinky/([^/]+)"
            $regex = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $route['pattern']);
            $regex = '#^' . $regex . '$#';

            // Check if the current URL matches the pattern
            if (preg_match($regex, $path, $matches)) {
                // Remove the full match (index 0), keeping only captured parameters
                array_shift($matches);

                // URL-decode extracted parameters (e.g. "john%20doe" -> "john doe")
                $params = array_map('rawurldecode', $matches);

                // If the path matched but the method did not (e.g. GET instead of POST)
                if ($route['method'] !== $method) {
                    $matchedPathButWrongMethod = true;
                    continue;
                }

                // Run the controller method and pass any parameters from the URL
                call_user_func_array($route['handler'], $params);
                return;
            }
        }

        // If the URL exists but was called with the wrong HTTP method
        if ($matchedPathButWrongMethod) {
            $this->sendJson(405, [
                'error'   => 'method_not_allowed',
                'message' => "Method {$method} is not allowed for URL {$path}."
            ]);
        }

        // If no route matched at all
        $this->sendJson(404, [
            'error'   => 'not_found',
            'message' => "No route found for URL: {$path}"
        ]);
    }

    /**
     * Helper to return a JSON error response and stop execution.
     * 
     * @param int $statusCode HTTP status code, e.g. 404 or 405
     * @param array<string, mixed> $data Response body
     * @return void
     */
    private function sendJson(int $statusCode, array $data): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
