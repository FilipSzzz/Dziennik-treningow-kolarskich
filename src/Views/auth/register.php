<?php
$error = $error ?? null;

ob_start(); ?>

<div class="auth-card glass-panel">
    <h2>Zarejestruj się w VeloLog</h2>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form action="/register" method="POST" class="auth-form">
        <div class="form-group">
            <label for="username">Nazwa użytkownika</label>
            <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($_SESSION['register_data']['username'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Hasło (minimum 10 znaków)</label>
            <input type="password" id="password" name="password" class="form-control" minlength="10" required>
        </div>
        <div class="form-group">
            <label for="password_confirm">Potwierdź hasło</label>
            <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="10" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Utwórz konto</button>
        <p style="margin-top: 15px; font-size: 0.9rem;">Masz już konto? <a href="/login">Zaloguj się</a></p>
    </form>
</div>

<?php 
unset($_SESSION['register_data']);

$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
