<?php
namespace App\Core;

class Router {
    private static $routes = [];
    private static $middlewares = [];

    // Registers a GET route
    public static function get($route, $handler, $middleware = []) {
        self::add('GET', $route, $handler, $middleware);
    }

    // Registers a POST route
    public static function post($route, $handler, $middleware = []) {
        self::add('POST', $route, $handler, $middleware);
    }

    // Adds a route to the internal route collection
    private static function add($method, $route, $handler, $middleware = []) {
        // Convert route to regex: /admin/student/edit/{id} -> ^/admin/student/edit/([^/]+)$
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<\1>[^/]+)', $route);
        $pattern = '#^' . $pattern . '$#';

        self::$routes[] = [
            'method' => $method,
            'route' => $route,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => is_array($middleware) ? $middleware : [$middleware]
        ];
    }

    // Dispatches the current HTTP request to the matched handler
    public static function dispatch($url, $method) {
        // Strip query string from URL
        if (($pos = strpos($url, '?')) !== false) {
            $url = substr($url, 0, $pos);
        }

        // Clean trailing slashes except for root
        if ($url !== '/' && substr($url, -1) === '/') {
            $url = rtrim($url, '/');
        }

        foreach (self::$routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $url, $matches)) {
                // Extract named parameters
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }

                // Execute middlewares
                if (!self::runMiddlewares($route['middleware'])) {
                    return; // Middleware handled redirection or error response
                }

                // Call the controller action
                list($controllerClass, $action) = explode('@', $route['handler']);
                $fullControllerClass = 'App\\Controllers\\' . $controllerClass;

                if (class_exists($fullControllerClass)) {
                    $controller = new $fullControllerClass();
                    if (method_exists($controller, $action)) {
                        // Call action with parameters
                        call_user_func_array([$controller, $action], $params);
                        return;
                    }
                }
                
                self::errorResponse(500, "Action {$action} not found in {$controllerClass}");
                return;
            }
        }

        // Route not found
        self::errorResponse(404, "Page Not Found: {$method} {$url}");
    }

    // Register a named middleware callback
    public static function registerMiddleware($name, $callback) {
        self::$middlewares[$name] = $callback;
    }

    // Runs registered middlewares for a route
    private static function runMiddlewares($middlewares) {
        foreach ($middlewares as $mw) {
            if (isset(self::$middlewares[$mw])) {
                $result = call_user_func(self::$middlewares[$mw]);
                if ($result === false) {
                    return false;
                }
            }
        }
        return true;
    }

    // Renders error responses
    public static function errorResponse($code, $message = '') {
        http_response_code($code);
        $file = APP_PATH . "/Views/errors/{$code}.php";
        
        if (file_exists($file)) {
            // Load custom error view
            require_once $file;
        } else {
            // Standard fallback response
            echo "<h1>Error {$code}</h1>";
            echo "<p>" . htmlspecialchars($message) . "</p>";
        }
        exit;
    }
}
