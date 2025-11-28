<?php

namespace App\Core;

/**
 * Enterprise Router System
 * Handles request dispatch, middleware processing and response management
 */
class Router
{
    private array $routes = [];
    private array $middleware = [];
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Register routes
     */
    public function register(string $path, string $controller, string $method): void
    {
        $this->routes[$path] = [
            'controller' => $controller,
            'method' => $method,
        ];
    }

    /**
     * Add global middleware
     */
    public function addMiddleware(callable $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    /**
     * Execute route dispatch
     */
    public function dispatch(string $requestUri): void
    {
        // Parse request path
        $path = parse_url($requestUri, PHP_URL_PATH);

        // Debug logging
        error_log("Router Dispatch: URI='{$requestUri}', Path='{$path}'");

        // Execute middleware
        foreach ($this->middleware as $middleware) {
            call_user_func($middleware);
        }

        // Match route
        if (!isset($this->routes[$path])) {
            error_log("Router 404: Path '{$path}' not found in routes: " . implode(', ', array_keys($this->routes)));
            $this->sendNotFound($path);
            return;
        }

        try {
            $route = $this->routes[$path];
            $controllerClass = 'App\\Controllers\\' . $route['controller'];

            // Check if controller exists
            if (!class_exists($controllerClass)) {
                throw new \Exception("Controller {$controllerClass} not found");
            }

            // Use container to instantiate controller
            try {
                $app = Application::getInstance();
                $controller = $app->make($controllerClass);
            } catch (\Throwable $e) {
                throw new \Exception("Failed to instantiate {$controllerClass}: " . $e->getMessage());
            }

            // Check if method exists
            $method = $route['method'];
            if (!method_exists($controller, $method)) {
                throw new \Exception("Method {$method} not found in {$controllerClass}");
            }

            // Call method
            try {
                $controller->$method();
            } catch (\Throwable $e) {
                throw new \Exception("Error calling {$controllerClass}::{$method}: " . $e->getMessage());
            }
        } catch (\Throwable $e) {
            error_log("Router Error: " . $e->getMessage() . "\nStack Trace:\n" . $e->getTraceAsString());
            $this->sendError($e->getMessage(), 500);
        }
    }

    /**
     * Send 404 response
     */
    private function sendNotFound(string $path): void
    {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'Not Found',
            'message' => 'The requested resource was not found',
            'path' => $path,
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Send error response
     */
    private function sendError(string $message, int $code = 500): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => 'Server Error',
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);

        // Log error
        error_log("Router Error [{$code}]: {$message}");
    }
}
