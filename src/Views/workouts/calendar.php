<?php
$year = $year ?? (int)date('Y');
$month = $month ?? (int)date('n');
$yearMonth = $yearMonth ?? date('Y-m');
$workoutsByDay = $workoutsByDay ?? [];
$daysInMonth = $daysInMonth ?? 30;
$dayOfWeek = $dayOfWeek ?? 1;
$isAdmin = $isAdmin ?? false;
$allUsers = $allUsers ?? [];

ob_start();

$monthsPl = [
    1 => 'Styczeń', 2 => 'Luty', 3 => 'Marzec', 4 => 'Kwiecień',
    5 => 'Maj', 6 => 'Czerwiec', 7 => 'Lipiec', 8 => 'Sierpień',
    9 => 'Wrzesień', 10 => 'Październik', 11 => 'Listopad', 12 => 'Grudzień'
];

$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

$buildCalUrl = function($newYear, $newMonth) {
    $params = $_GET;
    $params['year'] = $newYear;
    $params['month'] = $newMonth;
    return '/calendar?' . http_build_query($params);
};
?>

<div class="calendar-container glass-panel">
    <!-- Nagłówek z nawigacją miesięcy -->
    <div class="calendar-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <a href="<?= $buildCalUrl($prevYear, $prevMonth) ?>" class="btn btn-outline">&larr; Poprzedni</a>
        <h2 style="margin: 0; font-size: 1.5rem; font-weight: 700;"><?= $monthsPl[$month] . ' ' . $year ?></h2>
        <a href="<?= $buildCalUrl($nextYear, $nextMonth) ?>" class="btn btn-outline">Następny &rarr;</a>
    </div>

    <!-- Filtr użytkownika (admin) -->
    <?php if (isset($isAdmin) && $isAdmin): ?>
        <div class="calendar-filter" style="margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 15px;">
            <form action="/calendar" method="GET" style="display: flex; gap: 15px; align-items: flex-end;">
                <input type="hidden" name="year" value="<?= $year ?>">
                <input type="hidden" name="month" value="<?= $month ?>">
                <div class="form-group" style="margin-bottom: 0; flex: 1; max-width: 300px;">
                    <label style="font-weight: 600; font-size: 0.9rem;">Filtruj kalendarz po użytkowniku</label>
                    <select name="user_id" class="form-control" onchange="this.form.submit()">
                        <option value="">Wszyscy użytkownicy (wspólny podgląd)</option>
                        <?php foreach ($allUsers as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= (isset($_GET['user_id']) && $_GET['user_id'] == $u['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Siatka kalendarza -->
    <div class="calendar-grid">
        <div class="weekday-header">Pon</div>
        <div class="weekday-header">Wt</div>
        <div class="weekday-header">Śr</div>
        <div class="weekday-header">Cz</div>
        <div class="weekday-header">Pt</div>
        <div class="weekday-header">Sb</div>
        <div class="weekday-header">Nd</div>

        <?php
        // Puste komórki przed pierwszym dniem
        for ($i = 1; $i < $dayOfWeek; $i++) {
            echo '<div class="calendar-day empty"></div>';
        }

        // Dni miesiąca
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $hasWorkouts = isset($workoutsByDay[$d]);
            $dayClass = $hasWorkouts ? 'has-activity' : '';
            ?>
            <div class="calendar-day <?= $dayClass ?>">
                <span class="day-number"><?= $d ?></span>
                <?php if ($hasWorkouts): ?>
                    <div class="day-workouts">
                        <?php foreach ($workoutsByDay[$d] as $workout): ?>
                            <?php
                            $userPrefix = (isset($isAdmin) && $isAdmin && isset($workout['user_name'])) ? '[' . htmlspecialchars($workout['user_name']) . '] ' : '';
                            $titleParts = [$userPrefix . htmlspecialchars($workout['bike_name'] ?? 'Brak roweru') . ': ' . $workout['distance'] . ' km'];
                            if (!empty($workout['duration'])) {
                                $dur = (int)$workout['duration'];
                                $hours = floor($dur / 60);
                                $mins = $dur % 60;
                                $durText = $hours > 0 ? "{$hours}h {$mins}m" : "{$mins}m";
                                $speed = $workout['distance'] / ($dur / 60);
                                $titleParts[] = $durText . ' (' . number_format($speed, 1, ',', ' ') . ' km/h)';
                            }
                            if (!empty($workout['avg_power'])) $titleParts[] = $workout['avg_power'] . ' W';
                            if (!empty($workout['avg_hr'])) $titleParts[] = $workout['avg_hr'] . ' bpm';
                            $titleText = implode(', ', $titleParts);
                            ?>
                            <a href="/workout/edit?id=<?= $workout['id'] ?>" class="calendar-workout-link" title="<?= $titleText ?>">
                                <span class="workout-dot"></span>
                                <span class="workout-dist">
                                    <?php if (isset($isAdmin) && $isAdmin && isset($workout['user_name'])): ?>
                                        <small style="color: var(--accent); font-weight: 600; font-size: 0.7rem; display: block; overflow: hidden; text-overflow: ellipsis; max-width: 100%;"><?= htmlspecialchars($workout['user_name']) ?>:</small>
                                    <?php endif; ?>
                                    <?= number_format($workout['distance'], 1) ?> km
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php
        }
        ?>
    </div>
</div>

<style>
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 8px;
}
.weekday-header {
    text-align: center;
    font-weight: 600;
    color: var(--text-muted);
    padding: 10px 0;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.calendar-day {
    min-height: 100px;
    background: var(--bg-color);
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    padding: 8px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: background-color var(--transition), border-color var(--transition);
}
.calendar-day.empty {
    background: transparent;
    border-color: transparent;
}
.calendar-day.has-activity {
    border-color: var(--accent);
    background: rgba(37, 99, 235, 0.03);
}
.theme-dark .calendar-day.has-activity {
    background: rgba(59, 130, 246, 0.05);
}
.day-number {
    font-weight: 600;
    font-size: 0.95rem;
    color: var(--text-main);
}
.day-workouts {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-top: 10px;
}
.calendar-workout-link {
    display: flex;
    align-items: center;
    gap: 5px;
    background: var(--panel-bg);
    border: 1px solid var(--border-color);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--text-main);
    transition: transform 0.15s ease, border-color var(--transition);
}
.calendar-workout-link:hover {
    transform: translateY(-1px);
    border-color: var(--accent);
    color: var(--accent);
}
.workout-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background-color: var(--accent);
    display: inline-block;
}
.workout-dist {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>
