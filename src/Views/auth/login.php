<?php
$error = $error ?? null;

ob_start(); ?>

<div class="auth-card glass-panel">
    <h2>Zaloguj się do VeloLog</h2>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form action="/login" method="POST" class="auth-form">
        <div class="form-group">
            <label for="username">Nazwa użytkownika</label>
            <input type="text" id="username" name="username" class="form-control" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Hasło</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Zaloguj</button>
        <p style="margin-top: 15px; font-size: 0.9rem;">Nie masz konta? <a href="/register">Zarejestruj się</a></p>
    </form>
</div>

<?php 
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
