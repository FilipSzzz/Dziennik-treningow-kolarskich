<?php

namespace App\Controllers;

use App\Models\User;

class UserController extends BaseController {

    public function __construct() {
        parent::__construct();

        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit();
        }

        $user = User::findById($_SESSION['user_id']);
        if (!$user || $user['role'] !== 'admin') {
            $_SESSION['flash_error'] = 'Brak dostępu. Ta strona wymaga uprawnień administratora.';
            header('Location: /');
            exit();
        }
    }

    public function index() {
        $users = User::getAllWithStats();
        include __DIR__ . '/../Views/users/index.php';
    }
    // Zmiana roli USER <-> ADMIN
    public function toggleRole() {
        if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            header('Location: /users');
            exit();
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        if ($id) {
            // Nie można zmienić własnej roli
            if ($id === (int)$_SESSION['user_id']) {
                $_SESSION['flash_error'] = 'Nie możesz zmienić własnej roli.';
                header('Location: /users');
                exit();
            }

            $user = User::findById($id);
            if ($user) {
                // Zmiana roli na przeciwną
                $newRole = $user['role'] === 'admin' ? 'user' : 'admin';
                if (User::updateRole($id, $newRole)) {
                    $_SESSION['flash_success'] = "Zmieniono rolę użytkownika {$user['username']} na {$newRole}.";
                } else {
                    $_SESSION['flash_error'] = 'Wystąpił błąd podczas zmiany roli.';
                }
            } else {
                $_SESSION['flash_error'] = 'Nie znaleziono użytkownika.';
            }
        }

        header('Location: /users');
        exit();
    }

    public function delete() {
        if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            header('Location: /users');
            exit();
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        if ($id) {
            // Nie można usunąć samego siebie
            if ($id === (int)$_SESSION['user_id']) {
                $_SESSION['flash_error'] = 'Nie możesz usunąć własnego konta.';
                header('Location: /users');
                exit();
            }

            $user = User::findById($id);
            if ($user) {
                if (User::delete($id)) {
                    $_SESSION['flash_success'] = "Użytkownik {$user['username']} został usunięty.";
                } else {
                    $_SESSION['flash_error'] = 'Wystąpił błąd podczas usuwania użytkownika.';
                }
            } else {
                $_SESSION['flash_error'] = 'Nie znaleziono użytkownika.';
            }
        }

        header('Location: /users');
        exit();
    }
}
