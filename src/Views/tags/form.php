<?php
$action = $action ?? '';
$formData = $formData ?? [];
$isEdit = $isEdit ?? false;

ob_start(); ?>

<div class="form-container glass-panel">
    <h2><?= (isset($isEdit) && $isEdit) ? 'Edytuj tag' : 'Dodaj nowy tag' ?></h2>
    
    <form action="<?= htmlspecialchars($action) ?>" method="POST" class="workout-form">
        <div class="form-group">
            <label for="name">Nazwa Tagu</label>
            <input type="text" name="name" id="name" class="form-control" value="<?= htmlspecialchars($formData['name'] ?? '') ?>" required autofocus>
        </div>

        <div class="form-actions">
            <a href="/tags" class="btn btn-outline">Anuluj</a>
            <button type="submit" class="btn btn-primary">Zapisz tag</button>
        </div>
    </form>
</div>

<?php 
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>

