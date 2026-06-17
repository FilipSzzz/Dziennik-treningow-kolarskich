<?php
$workouts = $workouts ?? [];
$stats = $stats ?? ['total_distance' => 0, 'average_power' => 0];
$allTags = $allTags ?? [];
$totalPages = $totalPages ?? 1;
$page = $page ?? 1;
$isAdmin = $isAdmin ?? false;
$allUsers = $allUsers ?? [];

ob_start();

// Obliczenie kierunku sortowania
$currentSort = $_GET['sort'] ?? 'created_at';
$currentDir = $_GET['dir'] ?? 'DESC';

$nextDirCreatedAt = ($currentSort === 'created_at' && $currentDir === 'ASC') ? 'DESC' : 'ASC';
$nextDirDistance = ($currentSort === 'distance' && $currentDir === 'ASC') ? 'DESC' : 'ASC';
$nextDirAvgPower = ($currentSort === 'avg_power' && $currentDir === 'ASC') ? 'DESC' : 'ASC';

$arrowCreatedAt = ($currentSort === 'created_at') ? (($currentDir === 'ASC') ? '↑' : '↓') : '';
$arrowDistance = ($currentSort === 'distance') ? (($currentDir === 'ASC') ? '↑' : '↓') : '';
$arrowAvgPower = ($currentSort === 'avg_power') ? (($currentDir === 'ASC') ? '↑' : '↓') : '';

$urlParams = $_GET;
unset($urlParams['page']);

$linkSortCreatedAt = '?' . http_build_query(array_merge($urlParams, ['sort' => 'created_at', 'dir' => $nextDirCreatedAt]));
$linkSortDistance = '?' . http_build_query(array_merge($urlParams, ['sort' => 'distance', 'dir' => $nextDirDistance]));
$linkSortAvgPower = '?' . http_build_query(array_merge($urlParams, ['sort' => 'avg_power', 'dir' => $nextDirAvgPower]));

$linkExportCsv = '/workout/export?' . http_build_query($_GET);
?>

<div class="dashboard-header">
    <h1>Twoje Treningi</h1>
    <div class="actions">
        <a href="/calendar" class="btn btn-outline">Widok kalendarza</a>
        <a href="/workout/create" class="btn btn-primary">+ Dodaj trening</a>
        <a href="<?= htmlspecialchars($linkExportCsv) ?>" class="btn btn-outline">Eksportuj do CSV</a>
    </div>
</div>

<!-- Statystyki -->
<div class="stats-panel glass-panel">
    <div class="stat-box">
        <span class="stat-label">Łączny dystans</span>
        <span class="stat-value"><?= number_format($stats['total_distance'], 2, ',', ' ') ?> km</span>
    </div>
    <div class="stat-box">
        <span class="stat-label">Czas w siodle</span>
        <span class="stat-value">
            <?php 
            $dur = (int)($stats['total_duration'] ?? 0);
            $hours = floor($dur / 60);
            $mins = $dur % 60;
            echo $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";
            ?>
        </span>
    </div>
    <div class="stat-box">
        <span class="stat-label">Ilość treningów</span>
        <span class="stat-value"><?= (int)($stats['total_workouts'] ?? 0) ?></span>
    </div>
    <div class="stat-box">
        <span class="stat-label">Średnia moc całkowita</span>
        <span class="stat-value"><?= number_format($stats['average_power'], 0, '', ' ') ?> W</span>
    </div>
</div>

<!-- Filtry -->
<div class="glass-panel" style="margin-bottom: 20px;">
    <form action="/" method="GET" class="filter-form">
        <div style="display: flex; gap: 15px; align-items: flex-end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Min. dystans (km)</label>
                <input type="number" step="0.1" name="min_distance" class="form-control" value="<?= htmlspecialchars($_GET['min_distance'] ?? '') ?>" placeholder="np. 50">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Filtruj po tagu</label>
                <select name="tag_id" class="form-control">
                    <option value="">Wszystkie tagi</option>
                    <?php foreach ($allTags as $tag): ?>
                        <option value="<?= $tag['id'] ?>" <?= (isset($_GET['tag_id']) && $_GET['tag_id'] == $tag['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tag['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (isset($isAdmin) && $isAdmin): ?>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Filtruj po użytkowniku</label>
                    <select name="user_id" class="form-control">
                        <option value="">Wszyscy użytkownicy</option>
                        <?php foreach ($allUsers as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= (isset($_GET['user_id']) && $_GET['user_id'] == $u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">Filtruj</button>
            <a href="/" class="btn btn-outline">Wyczyść</a>
        </div>
    </form>
</div>

<!-- Tabela treningów -->
<div class="table-container glass-panel">
    <?php if (empty($workouts)): ?>
        <p class="empty-state">Brak treningów pasujących do kryteriów.</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th><a href="<?= htmlspecialchars($linkSortCreatedAt) ?>">Data <?= $arrowCreatedAt ?></a></th>
                    <?php if (isset($isAdmin) && $isAdmin): ?>
                        <th>Użytkownik</th>
                    <?php endif; ?>
                    <th>Rower</th>
                    <th><a href="<?= htmlspecialchars($linkSortDistance) ?>">Dystans (km) <?= $arrowDistance ?></a></th>
                    <th><a href="<?= htmlspecialchars($linkSortAvgPower) ?>">Średnia Moc (W) <?= $arrowAvgPower ?></a></th>
                    <th>Tętno (śr./maks.)</th>
                    <th>Tagi</th>
                    <th>Mapa/Zdjęcie</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workouts as $workout): ?>
                    <tr>
                        <td><?= date('d.m.Y H:i', strtotime($workout['created_at'])) ?></td>
                        <?php if (isset($isAdmin) && $isAdmin): ?>
                            <td style="font-weight: 500; color: var(--accent);"><?= htmlspecialchars($workout['user_name'] ?? 'Nieznany') ?></td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars($workout['bike_name'] ?? 'Brak') ?></td>
                        <td>
                            <?= number_format($workout['distance'], 2, ',', ' ') ?> km
                            <?php if (!empty($workout['duration'])): ?>
                                <?php 
                                $dur = (int)$workout['duration'];
                                $hours = floor($dur / 60);
                                $mins = $dur % 60;
                                $durText = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";
                                $speed = $workout['distance'] / ($dur / 60);
                                ?>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px; white-space: nowrap;">
                                    <?= $durText ?> (<?= number_format($speed, 1, ',', ' ') ?> km/h)
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $workout['avg_power'] ? htmlspecialchars($workout['avg_power']) . ' W' : '-' ?>
                            <?php if (!empty($workout['ftp'])): ?>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">FTP: <?= htmlspecialchars($workout['ftp']) ?> W</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($workout['avg_hr'] || $workout['max_hr']): ?>
                                <span><?= $workout['avg_hr'] ? htmlspecialchars($workout['avg_hr']) : '-' ?></span>
                                <span class="text-muted" style="font-size: 0.8rem;"> / </span>
                                <span style="font-weight: 500; color: var(--error-color);"><?= $workout['max_hr'] ? htmlspecialchars($workout['max_hr']) : '-' ?></span> <span class="text-muted" style="font-size: 0.75rem;">bpm</span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($workout['tags'])): ?>
                                <div class="tags-list">
                                    <?php foreach ($workout['tags'] as $tag): ?>
                                        <span class="badge"><?= htmlspecialchars($tag['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($workout['image_path']): ?>
                                <a href="/<?= htmlspecialchars($workout['image_path']) ?>" target="_blank" class="img-preview-link">Zobacz</a>
                            <?php else: ?>
                                <span class="text-muted">Brak</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="/workout/edit?id=<?= $workout['id'] ?>" class="btn btn-sm btn-outline">Edytuj</a>
                            <form action="/workout/delete" method="POST" onsubmit="return confirm('Czy na pewno chcesz usunąć ten trening?');">
                                <input type="hidden" name="id" value="<?= $workout['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Usuń</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Paginacja -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): 
                    $pageParams = $_GET;
                    $pageParams['page'] = $i;
                    $linkPage = '?' . http_build_query($pageParams);
                ?>
                    <a href="<?= htmlspecialchars($linkPage) ?>" class="page-link <?= $page === $i ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php 
$content = ob_get_clean(); 
include __DIR__ . '/../layout.php'; 
?>
