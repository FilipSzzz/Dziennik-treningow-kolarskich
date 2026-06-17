<?php

namespace App\Controllers;

use App\Models\User;

class AuthController extends BaseController {

    public function __construct() {
        parent::__construct();
    }

    public function showLogin() {
        // Przekierowanie jeśli już zalogowany
        if (isset($_SESSION['user_id'])) {
            header('Location: /');
            exit();
        }

        $error = null;
        if (isset($_SESSION['login_error'])) {
            $error = $_SESSION['login_error'];
            unset($_SESSION['login_error']);
        }

        include __DIR__ . '/../Views/auth/login.php';
    }

    public function showRegister() {

        if (isset($_SESSION['user_id'])) {
            header('Location: /');
            exit();
        }

        $error = null;
        if (isset($_SESSION['register_error'])) {
            $error = $_SESSION['register_error'];
            unset($_SESSION['register_error']);
        }

        include __DIR__ . '/../Views/auth/register.php';
    }
    // Gdy uzytkownik kliknie Utworz konto
    public function processRegister() {

        $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $passwordConfirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

        // Walidacja danych
        if (empty($username) || empty($password)) {
            $_SESSION['register_error'] = 'Wypełnij wszystkie pola.';
            $_SESSION['register_data'] = $_POST;
            header('Location: /register');
            exit();
        }

        if (strlen($password) < 10) {
            $_SESSION['register_error'] = 'Hasło musi mieć co najmniej 10 znaków.';
            $_SESSION['register_data'] = $_POST;
            header('Location: /register');
            exit();
        }

        if ($password !== $passwordConfirm) {
            $_SESSION['register_error'] = 'Hasła nie są identyczne.';
            $_SESSION['register_data'] = $_POST;
            header('Location: /register');
            exit();
        }

        // Sprawdzenie czy podany login istnieje
        if (User::findByUsername($username)) {
            $_SESSION['register_error'] = 'Użytkownik o takiej nazwie już istnieje.';
            $_SESSION['register_data'] = $_POST;
            header('Location: /register');
            exit();
        }

        if (User::create($username, $password)) {
            $_SESSION['flash_success'] = 'Konto zostało utworzone. Możesz się zalogować.';
            header('Location: /login');
            exit();
        } else {
            $_SESSION['register_error'] = 'Wystąpił błąd podczas tworzenia konta.';
            $_SESSION['register_data'] = $_POST;
            header('Location: /register');
            exit();
        }
    }

    public function processLogin() {

        $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if (empty($username) || empty($password)) {
            $_SESSION['login_error'] = 'Wypełnij wszystkie pola.';
            header('Location: /login');
            exit();
        }

        $user = User::findByUsername($username);

        // Weryfikacja hasła
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['flash_success'] = 'Zalogowano pomyślnie.';
            header('Location: /');
            exit();
        } else {
            $_SESSION['login_error'] = 'Nieprawidłowy login lub hasło.';
            header('Location: /login');
            exit();
        }
    }

    public function logout() {

        session_unset();
        session_destroy();

        session_start();
        $_SESSION['flash_success'] = 'Wylogowano pomyślnie.';
        header('Location: /login');
        exit();
    }
}
