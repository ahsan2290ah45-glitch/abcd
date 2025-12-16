<?php
/**
 * Custom Router
 * Handles URL routing without .php extensions
 */

namespace UltraWeb\Core;

class Router
{
    private array $routes = [];
    private string $currentPath = '';
    private string $currentMethod = '';
    private ?callable $notFoundHandler = null;

    public function __construct()
    {
        $this->currentPath = $this->parsePath();
        $this->currentMethod = $_SERVER['REQUEST_METHOD'];
    }

    /**
     * Register GET route
     */
    public function get(string $path, callable $handler): void
    {
        $this->registerRoute('GET', $path, $handler);
    }

    /**
     * Register POST route
     */
    public function post(string $path, callable $handler): void
    {
        $this->registerRoute('POST', $path, $handler);
    }

    /**
     * Register PUT route
     */
    public function put(string $path, callable $handler): void
    {
        $this->registerRoute('PUT', $path, $handler);
    }

    /**
     * Register DELETE route
     */
    public function delete(string $path, callable $handler): void
    {
        $this->registerRoute('DELETE', $path, $handler);
    }

    /**
     * Register a route
     */
    private function registerRoute(string $method, string $path, callable $handler): void
    {
        $pattern = $this->pathToRegex($path);
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'path' => $path,
            'handler' => $handler
        ];
    }

    /**
     * Set 404 handler
     */
    public function notFound(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    /**
     * Dispatch the request
     */
    public function dispatch(): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $this->currentMethod) {
                continue;
            }

            if (preg_match($route['pattern'], $this->currentPath, $matches)) {
                array_shift($matches);
                call_user_func_array($route['handler'], $matches);
                return;
            }
        }

        // No route found
        if ($this->notFoundHandler) {
            call_user_func($this->notFoundHandler);
        } else {
            http_response_code(404);
            echo 'Not Found';
        }
    }

    /**
     * Convert path pattern to regex
     */
    private function pathToRegex(string $path): string
    {
        $path = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $path . '$#';
    }

    /**
     * Parse request path
     */
    private function parsePath(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $basePath = str_replace('index.php', '', $_SERVER['SCRIPT_NAME']);
        $path = substr($path, strlen($basePath));
        return '/' . trim($path, '/');
    }

    /**
     * Generate URL for route
     */
    public function url(string $path, array $params = []): string
    {
        $url = BASE_URL . '/' . trim($path, '/');

        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $url;
    }
}
