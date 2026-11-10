<?php

namespace App;

class Router {
    /**
     * @var array<int, array{method: string, pattern: string, handler: callable}>
     */
    private array $routes = [];

    /**
     * @param string $method
     * @param string $pattern
     * @param callable $handler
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
     * @param string $method
     * @param string $uri
     * @return void
     */
    public function dispatch(string $method, string $uri): void {
        $path = parse_url($uri, PHP_URL_PATH);
        $method = strtoupper($method);

        // Normalize trailing slashes (except root '/')
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        $matchedMethod = false;

        foreach ($this->routes as $route) {
            // Convert {param} placeholders to regex named or positional groups
            $patternRegex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $route['pattern']);
            $patternRegex = '#^' . $patternRegex . '$#';

            if (preg_match($patternRegex, $path, $matches)) {
                if ($route['method'] !== $method) {
                    $matchedMethod = true;
                    continue;
                }

                // Filter out string keyed matches (named params)
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                call_user_func_array($route['handler'], array_values($params));
                return;
            }
        }

        if ($matchedMethod) {
            $this->respondJson(405, ['error' => 'method_not_allowed', 'message' => "Method {$method} not allowed for {$path}"]);
        }

        $this->respondJson(404, ['error' => 'not_found', 'message' => "Route {$path} not found"]);
    }

    /**
     * @param int $status
     * @param array<string, mixed> $data
     * @return void
     */
    private function respondJson(int $status, array $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
