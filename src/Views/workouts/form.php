<?php
$action = $action ?? '';
$formData = $formData ?? [];
$errors = $errors ?? [];
$bikes = $bikes ?? [];
$allTags = $allTags ?? [];
$isEdit = $isEdit ?? false;

ob_start(); ?>

<div class="form-container glass-panel">
    <h2><?= (isset($isEdit) && $isEdit) ? 'Edytuj trening' : 'Dodaj nowy trening' ?></h2>

    <form action="<?= htmlspecialchars($action) ?>" method="POST" enctype="multipart/form-data" class="workout-form">
        <div class="form-group">
            <label for="bike_id">Rower</label>
            <select name="bike_id" id="bike_id" class="form-control">
                <option value="">-- Wybierz rower --</option>
                <?php foreach ($bikes as $bike): ?>
                    <option value="<?= $bike['id'] ?>" <?= (isset($formData['bike_id']) && $formData['bike_id'] == $bike['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($bike['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="created_at">Data i godzina treningu *</label>
            <input type="datetime-local" name="created_at" id="created_at" class="form-control <?= isset($errors['created_at']) ? 'is-invalid' : '' ?>" value="<?= isset($formData['created_at']) ? date('Y-m-d\TH:i', strtotime($formData['created_at'])) : date('Y-m-d\TH:i') ?>" required>
            <?php if (isset($errors['created_at'])): ?>
                <div class="error-feedback"><?= htmlspecialchars($errors['created_at']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="distance">Dystans (km) *</label>
            <input type="number" step="0.01" name="distance" id="distance" class="form-control <?= isset($errors['distance']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($formData['distance'] ?? '') ?>" required>
            <?php if (isset($errors['distance'])): ?>
                <div class="error-feedback"><?= htmlspecialchars($errors['distance']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Czas trwania (dwa pola) -->
        <?php
        $hoursVal = '';
        $minsVal = '';
        if (isset($formData['duration_hours']) || isset($formData['duration_minutes'])) {
            $hoursVal = $formData['duration_hours'] ?? '';
            $minsVal = $formData['duration_minutes'] ?? '';
        } elseif (isset($formData['duration']) && $formData['duration'] !== '') {
            $dur = (int)$formData['duration'];
            $hoursVal = floor($dur / 60);
            $minsVal = $dur % 60;
        }
        ?>
        <div class="form-group">
            <div style="display: flex; gap: 15px;">
                <div style="flex: 1;">
                    <label for="duration_hours">Czas trwania (godziny)</label>
                    <input type="number" name="duration_hours" id="duration_hours" class="form-control <?= isset($errors['duration']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($hoursVal) ?>" min="0" placeholder="np. 2">
                </div>
                <div style="flex: 1;">
                    <label for="duration_minutes">Czas trwania (minuty)</label>
                    <input type="number" name="duration_minutes" id="duration_minutes" class="form-control <?= isset($errors['duration']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($minsVal) ?>" min="0" max="59" placeholder="np. 30">
                </div>
            </div>
            <?php if (isset($errors['duration'])): ?>
                <div class="error-feedback" style="margin-top: 5px;"><?= htmlspecialchars($errors['duration']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="avg_power">Średnia moc (W)</label>
            <input type="number" name="avg_power" id="avg_power" class="form-control <?= isset($errors['avg_power']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($formData['avg_power'] ?? '') ?>">
            <?php if (isset($errors['avg_power'])): ?>
                <div class="error-feedback"><?= htmlspecialchars($errors['avg_power']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="ftp">
                Moc progowa FTP (W) 
                <span style="display:inline-flex; align-items:center; justify-content:center; width:16px; height:16px; border-radius:50%; background:var(--bg-color); border:1px solid var(--border-color); color:var(--text-muted); font-size:0.7rem; cursor:help; margin-left:4px;" title="Functional Threshold Power - maksymalna średnia moc (wyrażona w Watach), którą jesteś w stanie utrzymać przez godzinę ciągłego wysiłku.">?</span>
            </label>
            <input type="number" name="ftp" id="ftp" class="form-control <?= isset($errors['ftp']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($formData['ftp'] ?? '') ?>">
            <?php if (isset($errors['ftp'])): ?>
                <div class="error-feedback"><?= htmlspecialchars($errors['ftp']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group" style="display: flex; gap: 15px;">
            <div style="flex: 1;">
                <label for="avg_hr">Średnie tętno (bpm)</label>
                <input type="number" name="avg_hr" id="avg_hr" class="form-control <?= isset($errors['avg_hr']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($formData['avg_hr'] ?? '') ?>">
                <?php if (isset($errors['avg_hr'])): ?>
                    <div class="error-feedback"><?= htmlspecialchars($errors['avg_hr']) ?></div>
                <?php endif; ?>
            </div>
            <div style="flex: 1;">
                <label for="max_hr">Maksymalne tętno (bpm)</label>
                <input type="number" name="max_hr" id="max_hr" class="form-control <?= isset($errors['max_hr']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($formData['max_hr'] ?? '') ?>">
                <?php if (isset($errors['max_hr'])): ?>
                    <div class="error-feedback"><?= htmlspecialchars($errors['max_hr']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tagi -->
        <div class="form-group">
            <label>Tagi</label>
            <div class="checkbox-group" style="display: flex; gap: 15px; flex-wrap: wrap; margin-top: 5px;">
                <?php foreach ($allTags as $tag): ?>
                    <label style="display: flex; align-items: center; gap: 5px; font-weight: normal;">
                        <input type="checkbox" name="tags[]" value="<?= $tag['id'] ?>" <?= (isset($formData['tags']) && in_array($tag['id'], $formData['tags'])) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($tag['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Upload zdjęcia -->
        <div class="form-group">
            <label for="image">Zdjęcie / Mapa trasy <?= (isset($isEdit) && $isEdit && !empty($formData['image_path'])) ? '(Pozostaw puste aby zachować obecne)' : '' ?></label>
            <input type="file" name="image" id="image" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" accept="image/jpeg,image/png,image/gif">
            <?php if (isset($errors['image'])): ?>
                <div class="error-feedback"><?= htmlspecialchars($errors['image']) ?></div>
            <?php endif; ?>
            <?php if (isset($isEdit) && $isEdit && !empty($formData['image_path'])): ?>
                <div class="current-image">
                    Obecny plik: <a href="/<?= htmlspecialchars($formData['image_path']) ?>" target="_blank">Zobacz</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <a href="/" class="btn btn-outline">Anuluj</a>
            <button type="submit" class="btn btn-primary">Zapisz trening</button>
        </div>
    </form>
</div>

<?php 
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
