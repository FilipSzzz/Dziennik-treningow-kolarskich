<?php
$tags = $tags ?? [];

ob_start(); ?>

<div class="dashboard-header">
    <h1>Zarządzanie Tagami</h1>
    <a href="/tags/create" class="btn btn-primary">+ Dodaj tag</a>
</div>

<div class="table-container glass-panel">
    <?php if (empty($tags)): ?>
        <p class="empty-state">Brak utworzonych tagów.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nazwa</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tags as $tag): ?>
                    <tr>
                        <td><?= htmlspecialchars($tag['id']) ?></td>
                        <td><span class="badge"><?= htmlspecialchars($tag['name']) ?></span></td>
                        <td class="actions">
                            <a href="/tags/edit?id=<?= $tag['id'] ?>" class="btn btn-sm btn-outline">Edytuj</a>
                            <form action="/tags/delete" method="POST" onsubmit="return confirm('Czy na pewno chcesz usunąć ten tag? Usunie to powiązania z treningami.');">
                                <input type="hidden" name="id" value="<?= $tag['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Usuń</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php 
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
