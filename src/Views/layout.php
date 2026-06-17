<?php
$theme = $theme ?? 'light';
$content = $content ?? '';

$theme = $_COOKIE['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VeloLog - Dziennik Kolarski</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'theme-dark' : '' ?>">
    <!-- Nawigacja -->
    <nav class="navbar">
        <div class="container nav-content">
            <a href="/" class="brand">VeloLog</a>
            <div class="nav-links">
                <a href="/theme/toggle" class="btn btn-sm btn-outline">Motyw: <?= $theme === 'dark' ? 'Ciemny' : 'Jasny' ?></a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="/calendar" class="btn btn-sm btn-outline">Kalendarz</a>
                    <!-- Linki admina -->
                    <?php
                        $user = \App\Models\User::findById($_SESSION['user_id']);
                        if ($user && $user['role'] === 'admin'):
                    ?>
                        <a href="/tags" class="btn btn-sm btn-outline">Zarządzanie Tagami</a>
                        <a href="/users" class="btn btn-sm btn-outline">Użytkownicy</a>
                    <?php endif; ?>
                    <span class="welcome-text">Witaj, <?= htmlspecialchars($_SESSION['username']) ?>!</span>
                    <a href="/logout" class="btn btn-outline">Wyloguj</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="container content">
        <!-- Powiadomienia flash -->
        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['flash_success']) ?>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['flash_error']) ?>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <?= $content ?? '' ?>
    </main>
</body>
</html>
