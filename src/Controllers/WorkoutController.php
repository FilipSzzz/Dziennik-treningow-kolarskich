<?php

namespace App\Controllers;

use App\Models\Workout;
use App\Models\Tag;

class WorkoutController extends BaseController {

    public function __construct() {
        parent::__construct();
    }

    // Lista treningów z filtrami i paginacją
    public function index() {
        $userId = $_SESSION['user_id'];

        $user = \App\Models\User::findById($userId);
        $isAdmin = ($user && $user['role'] === 'admin');

        // Pobranie filtrów z GET
        $filters = [];
        if (!empty($_GET['min_distance'])) {
            $filters['min_distance'] = (float)$_GET['min_distance'];
        }
        if (!empty($_GET['tag_id'])) {
            $filters['tag_id'] = (int)$_GET['tag_id'];
        }
        if ($isAdmin && !empty($_GET['user_id'])) {
            $filters['user_id'] = (int)$_GET['user_id'];
        }

        $sort = $_GET['sort'] ?? 'created_at';
        $dir = $_GET['dir'] ?? 'DESC';

        // Paginacja
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 5;
        $offset = ($page - 1) * $limit;

        $workouts = Workout::getAll($userId, $filters, $sort, $dir, $limit, $offset, $isAdmin);
        $totalWorkouts = Workout::countAll($userId, $filters, $isAdmin);
        $totalPages = ceil($totalWorkouts / $limit);

        $stats = Workout::getStats($userId);
        $allTags = Tag::getAll();
        $allUsers = $isAdmin ? \App\Models\User::getAll() : [];

        include __DIR__ . '/../Views/workouts/index.php';
    }

    // Eksport treningów do pliku CSV
    public function exportCsv() {
        $userId = $_SESSION['user_id'];

        $user = \App\Models\User::findById($userId);
        $isAdmin = ($user && $user['role'] === 'admin');

        $filters = [];
        if (!empty($_GET['min_distance'])) {
            $filters['min_distance'] = (float)$_GET['min_distance'];
        }
        if (!empty($_GET['tag_id'])) {
            $filters['tag_id'] = (int)$_GET['tag_id'];
        }
        if ($isAdmin && !empty($_GET['user_id'])) {
            $filters['user_id'] = (int)$_GET['user_id'];
        }
        $sort = $_GET['sort'] ?? 'created_at';
        $dir = $_GET['dir'] ?? 'DESC';

        $workouts = Workout::getAll($userId, $filters, $sort, $dir, 0, 0, $isAdmin);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=treningi_' . date('Y-m-d') . '.csv');

        $output = fopen('php://output', 'w');

        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        $headers = ['ID', 'Data'];
        if ($isAdmin) {
            $headers[] = 'Użytkownik';
        }
        $headers = array_merge($headers, ['Rower', 'Dystans (km)', 'Średnia moc (W)', 'FTP (W)', 'Śr. tętno (bpm)', 'Max. tętno (bpm)', 'Tagi']);
        fputcsv($output, $headers);

        foreach ($workouts as $w) {
            $tagNames = array_map(function($t) { return $t['name']; }, $w['tags'] ?? []);
            $row = [$w['id'], $w['created_at']];
            if ($isAdmin) {
                $row[] = $w['user_name'] ?? '';
            }
            $row = array_merge($row, [
                $w['bike_name'] ?? '',
                $w['distance'],
                $w['avg_power'],
                $w['ftp'],
                $w['avg_hr'],
                $w['max_hr'],
                implode(', ', $tagNames)
            ]);
            fputcsv($output, $row);
        }
        fclose($output);
        exit();
    }
    // Tworzenie nowego treningu
    public function create() {
        $bikes = Workout::getAllBikes();
        $allTags = Tag::getAll();

        // Zachowanie danych formularza po błędzie walidacji
        $formData = $_SESSION['form_data'] ?? [];
        $errors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_data'], $_SESSION['form_errors']);

        $action = '/workout/store';
        include __DIR__ . '/../Views/workouts/form.php';
    }
    // Zapisanie nowego treningu
    public function store() {

        $distance = trim($_POST['distance'] ?? '');
        $avgPower = trim($_POST['avg_power'] ?? '');
        $ftp = trim($_POST['ftp'] ?? '');
        $avgHr = trim($_POST['avg_hr'] ?? '');
        $maxHr = trim($_POST['max_hr'] ?? '');
        $createdAtInput = trim($_POST['created_at'] ?? '');
        $durHours = trim($_POST['duration_hours'] ?? '');
        $durMinutes = trim($_POST['duration_minutes'] ?? '');
        $duration = null;
        if ($durHours !== '' || $durMinutes !== '') {
            $hoursVal = $durHours !== '' ? (int)$durHours : 0;
            $minutesVal = $durMinutes !== '' ? (int)$durMinutes : 0;
            $duration = $hoursVal * 60 + $minutesVal;
        }
        $bikeId = trim($_POST['bike_id'] ?? '');
        $tagIds = $_POST['tags'] ?? [];

        // Walidacja formularza
        $errors = [];
        if (empty($distance) || !is_numeric($distance) || $distance <= 0 || $distance > 1000) {
            $errors['distance'] = 'Dystans musi być z przedziału 0-1000 km.';
        }
        if ($avgPower !== '' && (!is_numeric($avgPower) || $avgPower < 0 || $avgPower > 2000)) {
            $errors['avg_power'] = 'Średnia moc musi być z przedziału 0-2000 W.';
        }
        if ($ftp !== '' && (!is_numeric($ftp) || $ftp <= 0 || $ftp > 1000)) {
            $errors['ftp'] = 'FTP musi być z przedziału 1-1000 W.';
        }
        if ($avgHr !== '' && (!is_numeric($avgHr) || $avgHr <= 0 || $avgHr > 250)) {
            $errors['avg_hr'] = 'Średnie tętno musi być z przedziału 1-250 bpm.';
        }
        if ($maxHr !== '' && (!is_numeric($maxHr) || $maxHr <= 0 || $maxHr > 250)) {
            $errors['max_hr'] = 'Maksymalne tętno musi być z przedziału 1-250 bpm.';
        }
        if ($avgHr !== '' && $maxHr !== '' && (int)$avgHr > (int)$maxHr) {
            $errors['avg_hr'] = 'Średnie tętno nie może być większe niż tętno maksymalne.';
        }
        if (($durHours !== '' && (!is_numeric($durHours) || $durHours < 0)) || 
            ($durMinutes !== '' && (!is_numeric($durMinutes) || $durMinutes < 0 || $durMinutes >= 60))) {
            $errors['duration'] = 'Czas trwania musi być poprawną liczbą godzin (>= 0) i minut (0-59).';
        }
        if ($duration !== null && $duration <= 0) {
            $errors['duration'] = 'Czas trwania musi być większy od zera.';
        }
        if (!empty($createdAtInput) && strtotime($createdAtInput) > time()) {
            $errors['created_at'] = 'Data treningu nie może być z przyszłości.';
        }

        // Upload zdjęcia
        $hasImage = false;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $hasImage = true;
                $fileType = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (!in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $errors['image'] = 'Dozwolone są tylko pliki JPG, JPEG, PNG, GIF.';
                }
            } else {
                $errors['image'] = 'Wystąpił błąd podczas wgrywania pliku (kod błędu: ' . $_FILES['image']['error'] . ').';
            }
        }

        if (count($errors) > 0) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data'] = $_POST;
            header('Location: /workout/create');
            exit();
        }

        // Przeniesienie pliku do uploads/
        $imagePath = null;
        if ($hasImage) {
            $uploadDir = __DIR__ . '/../../public/uploads/';
            if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }

            $fileName = time() . '_' . basename($_FILES['image']['name']);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $imagePath = 'uploads/' . $fileName;
            } else {
                $_SESSION['flash_error'] = 'Wystąpił błąd podczas wgrywania pliku.';
                header('Location: /workout/create');
                exit();
            }
        }

        // Zapis do bazy
        $createdAt = !empty($createdAtInput) ? date('Y-m-d H:i:s', strtotime($createdAtInput)) : date('Y-m-d H:i:s');
        if (Workout::create([
            'user_id' => $_SESSION['user_id'],
            'bike_id' => $bikeId ? (int)$bikeId : null,
            'distance' => (float)$distance,
            'avg_power' => ($avgPower !== '') ? (int)$avgPower : null,
            'ftp' => ($ftp !== '') ? (int)$ftp : null,
            'avg_hr' => ($avgHr !== '') ? (int)$avgHr : null,
            'max_hr' => ($maxHr !== '') ? (int)$maxHr : null,
            'duration' => ($duration !== '') ? (int)$duration : null,
            'created_at' => $createdAt,
            'image_path' => $imagePath
        ], $tagIds)) {
            $_SESSION['flash_success'] = 'Trening został pomyślnie dodany.';
            header('Location: /');
        } else {
            // Usunięcie uploadowanego pliku jeśli zapis się nie udał
            if ($imagePath && file_exists(__DIR__ . '/../../public/' . $imagePath)) {
                unlink(__DIR__ . '/../../public/' . $imagePath);
            }
            $_SESSION['flash_error'] = 'Wystąpił błąd podczas dodawania treningu.';
            header('Location: /workout/create');
        }
        exit();
    }   
    // Edycja treningu
    public function edit() {
        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /'); exit(); }

        $userId = $_SESSION['user_id'];
        $user = \App\Models\User::findById($userId);
        $isAdmin = ($user && $user['role'] === 'admin');

        $workout = Workout::find((int)$id, $userId, $isAdmin);
        if (!$workout) {
            $_SESSION['flash_error'] = 'Nie znaleziono treningu lub nie masz do niego dostępu.';
            header('Location: /'); exit();
        }

        $bikes = Workout::getAllBikes();
        $allTags = Tag::getAll();

        $formData = $_SESSION['form_data'] ?? $workout;
        if (!isset($formData['tags']) && isset($formData['tag_ids'])) {
            $formData['tags'] = $formData['tag_ids'];
        }
        $errors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_data'], $_SESSION['form_errors']);

        $action = '/workout/update?id=' . $id;
        $isEdit = true;
        include __DIR__ . '/../Views/workouts/form.php';
    }
    // Edycja treningu
    public function update() {
        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /'); exit(); }

        $distance = trim($_POST['distance'] ?? '');
        $avgPower = trim($_POST['avg_power'] ?? '');
        $ftp = trim($_POST['ftp'] ?? '');
        $avgHr = trim($_POST['avg_hr'] ?? '');
        $maxHr = trim($_POST['max_hr'] ?? '');
        $createdAtInput = trim($_POST['created_at'] ?? '');
        $durHours = trim($_POST['duration_hours'] ?? '');
        $durMinutes = trim($_POST['duration_minutes'] ?? '');
        $duration = null;
        if ($durHours !== '' || $durMinutes !== '') {
            $hoursVal = $durHours !== '' ? (int)$durHours : 0;
            $minutesVal = $durMinutes !== '' ? (int)$durMinutes : 0;
            $duration = $hoursVal * 60 + $minutesVal;
        }
        $bikeId = trim($_POST['bike_id'] ?? '');
        $tagIds = $_POST['tags'] ?? [];

        $userId = $_SESSION['user_id'];
        $user = \App\Models\User::findById($userId);
        $isAdmin = ($user && $user['role'] === 'admin');

        $workout = Workout::find((int)$id, $userId, $isAdmin);
        if (!$workout) {
            $_SESSION['flash_error'] = 'Nie masz dostępu do tego treningu.';
            header('Location: /'); exit();
        }

        // Walidacja formularza
        $errors = [];
        if (empty($distance) || !is_numeric($distance) || $distance <= 0 || $distance > 1000) {
            $errors['distance'] = 'Dystans musi być z przedziału 0-1000 km.';
        }
        if ($avgPower !== '' && (!is_numeric($avgPower) || $avgPower < 0 || $avgPower > 2000)) {
            $errors['avg_power'] = 'Średnia moc musi być z przedziału 0-2000 W.';
        }
        if ($ftp !== '' && (!is_numeric($ftp) || $ftp <= 0 || $ftp > 1000)) {
            $errors['ftp'] = 'FTP musi być z przedziału 1-1000 W.';
        }
        if ($avgHr !== '' && (!is_numeric($avgHr) || $avgHr <= 0 || $avgHr > 250)) {
            $errors['avg_hr'] = 'Średnie tętno musi być z przedziału 1-250 bpm.';
        }
        if ($maxHr !== '' && (!is_numeric($maxHr) || $maxHr <= 0 || $maxHr > 250)) {
            $errors['max_hr'] = 'Maksymalne tętno musi być z przedziału 1-250 bpm.';
        }
        if ($avgHr !== '' && $maxHr !== '' && (int)$avgHr > (int)$maxHr) {
            $errors['avg_hr'] = 'Średnie tętno nie może być większe niż tętno maksymalne.';
        }
        if (($durHours !== '' && (!is_numeric($durHours) || $durHours < 0)) || 
            ($durMinutes !== '' && (!is_numeric($durMinutes) || $durMinutes < 0 || $durMinutes >= 60))) {
            $errors['duration'] = 'Czas trwania musi być poprawną liczbą godzin (>= 0) i minut (0-59).';
        }
        if ($duration !== null && $duration <= 0) {
            $errors['duration'] = 'Czas trwania musi być większy od zera.';
        }
        if (!empty($createdAtInput) && strtotime($createdAtInput) > time()) {
            $errors['created_at'] = 'Data treningu nie może być z przyszłości.';
        }

        // Upload zdjęcia
        $hasImage = false;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $hasImage = true;
                $fileType = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (!in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $errors['image'] = 'Dozwolone są tylko pliki JPG, JPEG, PNG, GIF.';
                }
            } else {
                $errors['image'] = 'Wystąpił błąd podczas wgrywania pliku (kod błędu: ' . $_FILES['image']['error'] . ').';
            }
        }

        if (count($errors) > 0) {
            $_SESSION['form_errors'] = $errors;
            $_POST['image_path'] = $workout['image_path'];
            $_SESSION['form_data'] = $_POST;
            header('Location: /workout/edit?id=' . $id);
            exit();
        }

        $imagePath = $workout['image_path'];
        $oldImagePath = $workout['image_path'];
        $newImageUploaded = false;

        if ($hasImage) {
            $uploadDir = __DIR__ . '/../../public/uploads/';
            $fileName = time() . '_' . basename($_FILES['image']['name']);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $imagePath = 'uploads/' . $fileName;
                $newImageUploaded = true;
            } else {
                $_SESSION['flash_error'] = 'Wystąpił błąd podczas wgrywania pliku.';
                header('Location: /workout/edit?id=' . $id);
                exit();
            }
        }

        // Zapis do bazy
        $createdAt = !empty($createdAtInput) ? date('Y-m-d H:i:s', strtotime($createdAtInput)) : $workout['created_at'];
        if (Workout::update((int)$id, $userId, [
            'bike_id' => $bikeId ? (int)$bikeId : null,
            'distance' => (float)$distance,
            'avg_power' => ($avgPower !== '') ? (int)$avgPower : null,
            'ftp' => ($ftp !== '') ? (int)$ftp : null,
            'avg_hr' => ($avgHr !== '') ? (int)$avgHr : null,
            'max_hr' => ($maxHr !== '') ? (int)$maxHr : null,
            'duration' => ($duration !== '') ? (int)$duration : null,
            'created_at' => $createdAt,
            'image_path' => $imagePath
        ], $tagIds, $isAdmin)) {
            // Usunięcie starego zdjęcia jeśli wgrano nowe
            if ($newImageUploaded && $oldImagePath && file_exists(__DIR__ . '/../../public/' . $oldImagePath)) {
                unlink(__DIR__ . '/../../public/' . $oldImagePath);
            }
            $_SESSION['flash_success'] = 'Trening został zaktualizowany.';
            header('Location: /');
        } else {
            if ($newImageUploaded && $imagePath && file_exists(__DIR__ . '/../../public/' . $imagePath)) {
                unlink(__DIR__ . '/../../public/' . $imagePath);
            }
            $_SESSION['flash_error'] = 'Wystąpił błąd podczas aktualizacji treningu.';
            header('Location: /workout/edit?id=' . $id);
        }
        exit();
    }

    public function delete() {

        if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            header('Location: /'); exit();
        }
        $id = $_POST['id'] ?? null;
        if ($id) {
            $userId = $_SESSION['user_id'];
            $user = \App\Models\User::findById($userId);
            $isAdmin = ($user && $user['role'] === 'admin');

            if (Workout::delete((int)$id, $userId, $isAdmin)) {
                $_SESSION['flash_success'] = 'Trening został usunięty.';
            } else {
                $_SESSION['flash_error'] = 'Nie udało się usunąć treningu.';
            }
        }

        header('Location: /');
        exit();
    }

    // Widok kalendarza
    public function calendar() {
        $userId = $_SESSION['user_id'];

        $user = \App\Models\User::findById($userId);
        $isAdmin = ($user && $user['role'] === 'admin');

        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        if ($month < 1) { $month = 12; $year--; }
        if ($month > 12) { $month = 1; $year++; }

        $yearMonth = sprintf('%04d-%02d', $year, $month);

        // Pobranie treningów z danego miesiąca
        $workouts = [];
        if ($isAdmin) {
            $filterUserId = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;
            if ($filterUserId) {
                $workouts = Workout::getByMonth($filterUserId, $yearMonth);
            } else {
                $workouts = Workout::getByMonthAdmin($yearMonth);
            }
            $allUsers = \App\Models\User::getAll();
        } else {
            $workouts = Workout::getByMonth($userId, $yearMonth);
            $allUsers = [];
        }

        // Grupowanie treningów po dniach
        $workoutsByDay = [];
        foreach ($workouts as $w) {
            $day = (int)date('j', strtotime($w['created_at']));
            $workoutsByDay[$day][] = $w;
        }

        // Dane do siatki kalendarza
        $firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
        $daysInMonth = (int)date('t', $firstDayOfMonth);
        $dayOfWeek = (int)date('N', $firstDayOfMonth); // 1=pon, 7=niedz

        include __DIR__ . '/../Views/workouts/calendar.php';
    }
}
