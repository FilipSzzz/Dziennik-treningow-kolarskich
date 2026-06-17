<?php
$users = $users ?? [];
$currentUserId = $_SESSION['user_id'] ?? null;

ob_start(); ?>

<div class="dashboard-header">
    <h1>Zarządzanie Użytkownikami</h1>
</div>

<div class="table-container glass-panel">
    <?php if (empty($users)): ?>
        <p class="empty-state">Brak zarejestrowanych użytkowników.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nazwa użytkownika</th>
                    <th>Rola</th>
                    <th>Liczba treningów</th>
                    <th>Łączny dystans</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['id']) ?></td>
                        <td style="font-weight: 600;"><?= htmlspecialchars($user['username']) ?></td>
                        <td>
                            <span class="badge" style="background-color: <?= $user['role'] === 'admin' ? '#fee2e2; color: #991b1b; border-color: #fca5a5;' : '#e0f2fe; color: #075985; border-color: #7dd3fc;' ?>">
                                <?= htmlspecialchars($user['role']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($user['workouts_count']) ?></td>
                        <td><?= number_format($user['total_distance'], 2, ',', ' ') ?> km</td>
                        <td class="actions">
                            <?php if ((int)$user['id'] !== (int)$currentUserId): ?>
                                <form action="/users/toggle-role" method="POST">
                                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline">
                                        <?= $user['role'] === 'admin' ? 'Zmień na Użytkownika' : 'Zmień na Admina' ?>
                                    </button>
                                </form>
                                <form action="/users/delete" method="POST" onsubmit="return confirm('Czy na pewno chcesz bezpowrotnie usunąć użytkownika <?= htmlspecialchars($user['username']) ?> wraz ze wszystkimi jego treningami?');">
                                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Usuń</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted" style="font-size: 0.85rem; font-style: italic;">To Ty</span>
                            <?php endif; ?>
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
