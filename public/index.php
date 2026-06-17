<?php

// Ładowanie plików
require_once __DIR__ . '/../src/Core/Database.php';
require_once __DIR__ . '/../src/Core/Router.php';
require_once __DIR__ . '/../src/Models/User.php';
require_once __DIR__ . '/../src/Models/Workout.php';
require_once __DIR__ . '/../src/Models/Tag.php';
require_once __DIR__ . '/../src/Controllers/BaseController.php';
require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/WorkoutController.php';
require_once __DIR__ . '/../src/Controllers/ThemeController.php';
require_once __DIR__ . '/../src/Controllers/TagController.php';
require_once __DIR__ . '/../src/Controllers/UserController.php';

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\WorkoutController;
use App\Controllers\ThemeController;
use App\Controllers\TagController;
use App\Controllers\UserController;

$router = new Router();

// Trasy autoryzacji
$router->add('GET', '/login', AuthController::class, 'showLogin', false);
$router->add('POST', '/login', AuthController::class, 'processLogin', false);
$router->add('GET', '/register', AuthController::class, 'showRegister', false);
$router->add('POST', '/register', AuthController::class, 'processRegister', false);
$router->add('GET', '/logout', AuthController::class, 'logout', false);

// Zmiana motywu
$router->add('GET', '/theme/toggle', ThemeController::class, 'toggle', false);

// Trasy treningów
$router->add('GET', '/', WorkoutController::class, 'index', true);
$router->add('GET', '/calendar', WorkoutController::class, 'calendar', true);
$router->add('GET', '/workout/export', WorkoutController::class, 'exportCsv', true);
$router->add('GET', '/workout/create', WorkoutController::class, 'create', true);
$router->add('POST', '/workout/store', WorkoutController::class, 'store', true);
$router->add('GET', '/workout/edit', WorkoutController::class, 'edit', true);
$router->add('POST', '/workout/update', WorkoutController::class, 'update', true);
$router->add('POST', '/workout/delete', WorkoutController::class, 'delete', true);

// Trasy tagów (admin)
$router->add('GET', '/tags', TagController::class, 'index', true);
$router->add('GET', '/tags/create', TagController::class, 'create', true);
$router->add('POST', '/tags/store', TagController::class, 'store', true);
$router->add('GET', '/tags/edit', TagController::class, 'edit', true);
$router->add('POST', '/tags/update', TagController::class, 'update', true);
$router->add('POST', '/tags/delete', TagController::class, 'delete', true);

// Trasy użytkowników (admin)
$router->add('GET', '/users', UserController::class, 'index', true);
$router->add('POST', '/users/toggle-role', UserController::class, 'toggleRole', true);
$router->add('POST', '/users/delete', UserController::class, 'delete', true);

// Obsługa żądania
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$router->dispatch($uri, $method);
