<?php

namespace App\Core;

class Router {
    private array $routes = [];

    // Dodanie nowej trasy do tablicy
    public function add(string $method, string $path, string $controller, string $action, bool $requiresAuth = true): void {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'controller' => $controller,
            'action' => $action,
            'requiresAuth' => $requiresAuth
        ];
    }

    // Dopasowanie URL do trasy i wywołanie odpowiedniego kontrolera
    public function dispatch(string $uri, string $requestMethod): void {
        $path = parse_url($uri, PHP_URL_PATH);
        if ($path === null) $path = '/';

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['path'] === $path && $route['method'] === strtoupper($requestMethod)) {
                // Sprawdzenie czy użytkownik jest zalogowany
                if ($route['requiresAuth']) {
                    if (session_status() === PHP_SESSION_NONE) {
                        session_start();
                    }
                    if (!isset($_SESSION['user_id']) || !\App\Models\User::findById((int)$_SESSION['user_id'])) {
                        unset($_SESSION['user_id'], $_SESSION['username']);
                        header('Location: /login');
                        exit();
                    }
                }

                // Utworzenie kontrolera i wywołanie akcji
                $controllerClass = $route['controller'];
                if (!class_exists($controllerClass)) {
                    $controllerClass = "\\App\\Controllers\\" . $controllerClass;
                }
                if (class_exists($controllerClass)) {
                    $controllerInstance = new $controllerClass();
                    $action = $route['action'];
                    if (method_exists($controllerInstance, $action)) {
                        $controllerInstance->$action();
                        return;
                    }
                }
            }
        }

        http_response_code(404);
        echo "404 Not Found";
    }
}
