<?php

namespace App\Controllers;

use App\Models\Tag;
use App\Models\User;

class TagController extends BaseController {

    public function __construct() {
        parent::__construct();

        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit();
        }
        // Tylko admin ma dostęp
        $user = User::findById($_SESSION['user_id']);
        if (!$user || $user['role'] !== 'admin') {
            $_SESSION['flash_error'] = 'Brak dostępu. Ta strona wymaga uprawnień administratora.';
            header('Location: /');
            exit();
        }
    }

    public function index() {
        $tags = Tag::getAll();
        include __DIR__ . '/../Views/tags/index.php';
    }

    public function create() {
        $action = '/tags/store';
        include __DIR__ . '/../Views/tags/form.php';
    }

    public function store() {
        // Walidacja nazwy
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $_SESSION['flash_error'] = 'Nazwa tagu nie może być pusta.';
            header('Location: /tags/create');
            exit();
        }

        if (Tag::create($name)) {
            $_SESSION['flash_success'] = 'Tag został dodany.';
        } else {
            $_SESSION['flash_error'] = 'Błąd dodawania tagu (nazwa może już istnieć).';
        }
        header('Location: /tags');
        exit();
    }

    public function edit() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: /tags');
            exit();
        }

        $tag = Tag::find((int)$id);
        if (!$tag) {
            $_SESSION['flash_error'] = 'Nie znaleziono tagu.';
            header('Location: /tags');
            exit();
        }

        $formData = $tag;
        $isEdit = true;
        $action = '/tags/update?id=' . $id;
        include __DIR__ . '/../Views/tags/form.php';
    }

    public function update() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: /tags');
            exit();
        }

        // Walidacja nazwy
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $_SESSION['flash_error'] = 'Nazwa tagu nie może być pusta.';
            header('Location: /tags/edit?id=' . $id);
            exit();
        }

        if (Tag::update((int)$id, $name)) {
            $_SESSION['flash_success'] = 'Tag został zaktualizowany.';
        } else {
            $_SESSION['flash_error'] = 'Błąd aktualizacji tagu.';
        }
        header('Location: /tags');
        exit();
    }

    public function delete() {
        if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            header('Location: /tags');
            exit();
        }

        $id = isset($_POST['id']) ? $_POST['id'] : null;
        if ($id && Tag::delete((int)$id)) {
            $_SESSION['flash_success'] = 'Tag został usunięty.';
        } else {
            $_SESSION['flash_error'] = 'Błąd usuwania tagu.';
        }
        header('Location: /tags');
        exit();
    }
}
