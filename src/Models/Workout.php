<?php

namespace App\Models;

use App\Core\Database;

class Workout {

    public static function getAll(int $userId, array $filters = [], string $sort = 'created_at', string $dir = 'DESC', int $limit = 0, int $offset = 0, bool $isAdmin = false): array {
        $db = Database::getInstance();
        $params = [];

        if ($isAdmin) {
            $whereClause = "1=1";
            if (!empty($filters['user_id'])) {
                $whereClause .= " AND w.user_id = :user_id";
                $params['user_id'] = $filters['user_id'];
            }
        } else {
            $whereClause = "w.user_id = :user_id";
            $params['user_id'] = $userId;
        }

        // Filtr minimalnego dystansu
        if (!empty($filters['min_distance'])) {
            $whereClause .= " AND w.distance >= :min_distance";
            $params['min_distance'] = $filters['min_distance'];
        }

        // Filtr po tagu
        $joinTags = "";
        if (!empty($filters['tag_id'])) {
            $joinTags = "JOIN workout_tags wt ON w.id = wt.workout_id AND wt.tag_id = :tag_id";
            $params['tag_id'] = $filters['tag_id'];
        }

        $allowedSorts = ['created_at', 'distance', 'avg_power'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'created_at';
        }
        $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

        $limitClause = "";
        if ($limit > 0) {
            $limitClause = "LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        }

        $query = "
            SELECT w.*, b.name as bike_name, u.username as user_name
            FROM workouts w 
            LEFT JOIN bikes b ON w.bike_id = b.id 
            LEFT JOIN users u ON w.user_id = u.id
            $joinTags
            WHERE $whereClause
            ORDER BY w.$sort $dir
            $limitClause
        ";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $workouts = $stmt->fetchAll();

        // Tagi do kazdego treningu
        foreach ($workouts as &$workout) {
            $workout['tags'] = self::getTagsForWorkout((int)$workout['id']);
        }

        return $workouts;
    }

    public static function countAll(int $userId, array $filters = [], bool $isAdmin = false): int {
        $db = Database::getInstance();
        $params = [];

        if ($isAdmin) {
            $whereClause = "1=1";
            if (!empty($filters['user_id'])) {
                $whereClause .= " AND w.user_id = :user_id";
                $params['user_id'] = $filters['user_id'];
            }
        } else {
            $whereClause = "w.user_id = :user_id";
            $params['user_id'] = $userId;
        }

        if (!empty($filters['min_distance'])) {
            $whereClause .= " AND w.distance >= :min_distance";
            $params['min_distance'] = $filters['min_distance'];
        }

        $joinTags = "";
        if (!empty($filters['tag_id'])) {
            $joinTags = "JOIN workout_tags wt ON w.id = wt.workout_id AND wt.tag_id = :tag_id";
            $params['tag_id'] = $filters['tag_id'];
        }

        $query = "SELECT COUNT(*) FROM workouts w $joinTags WHERE $whereClause";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function getTagsForWorkout(int $workoutId): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT t.* FROM tags t
            JOIN workout_tags wt ON t.id = wt.tag_id
            WHERE wt.workout_id = :workout_id
        ");
        $stmt->execute(['workout_id' => $workoutId]);
        return $stmt->fetchAll();
    }

    public static function find(int $id, int $userId, bool $isAdmin = false): ?array {
        $db = Database::getInstance();
        if ($isAdmin) {
            $stmt = $db->prepare("SELECT * FROM workouts WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
        } else {
            $stmt = $db->prepare("SELECT * FROM workouts WHERE id = :id AND user_id = :user_id LIMIT 1");
            $stmt->execute(['id' => $id, 'user_id' => $userId]);
        }
        $workout = $stmt->fetch();
        if ($workout) {
            $workout['tag_ids'] = array_column(self::getTagsForWorkout($id), 'id');
        }
        return $workout ?: null;
    }

    // Obliczenie statystyk użytkownika
    public static function getStats(int $userId): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT 
                SUM(distance) as total_distance, 
                AVG(avg_power) as average_power,
                SUM(duration) as total_duration,
                COUNT(id) as total_workouts
            FROM workouts
            WHERE user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        $stats = $stmt->fetch();
        return [
            'total_distance' => $stats['total_distance'] ?? 0,
            'average_power' => $stats['average_power'] ?? 0,
            'total_duration' => $stats['total_duration'] ?? 0,
            'total_workouts' => $stats['total_workouts'] ?? 0
        ];
    }

    public static function create(array $data, array $tagIds = []): bool {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO workouts (user_id, bike_id, distance, avg_power, ftp, avg_hr, max_hr, duration, image_path, created_at) 
                VALUES (:user_id, :bike_id, :distance, :avg_power, :ftp, :avg_hr, :max_hr, :duration, :image_path, :created_at)
            ");
            $stmt->execute([
                'user_id' => $data['user_id'],
                'bike_id' => $data['bike_id'] ?? null,
                'distance' => $data['distance'],
                'avg_power' => $data['avg_power'] ?? null,
                'ftp' => $data['ftp'] ?? null,
                'avg_hr' => $data['avg_hr'] ?? null,
                'max_hr' => $data['max_hr'] ?? null,
                'duration' => $data['duration'] ?? null,
                'image_path' => $data['image_path'] ?? null,
                'created_at' => $data['created_at'] ?? date('Y-m-d H:i:s')
            ]);

            $workoutId = $db->lastInsertId();
            // Synchronizacja tagów treningu
            self::syncTags((int)$workoutId, $tagIds);

            $db->commit();
            return true;
        } catch (\Exception $e) {
            error_log("Błąd w Workout::create: " . $e->getMessage());
            $db->rollBack();
            return false;
        }
    }

    public static function update(int $id, int $userId, array $data, array $tagIds = [], bool $isAdmin = false): bool {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            if ($isAdmin) {
                $stmt = $db->prepare("
                    UPDATE workouts 
                    SET bike_id = :bike_id, distance = :distance, avg_power = :avg_power, 
                        ftp = :ftp, avg_hr = :avg_hr, max_hr = :max_hr, duration = :duration, 
                        image_path = :image_path, created_at = :created_at 
                    WHERE id = :id
                ");
                $stmt->execute([
                    'id' => $id,
                    'bike_id' => $data['bike_id'] ?? null,
                    'distance' => $data['distance'],
                    'avg_power' => $data['avg_power'] ?? null,
                    'ftp' => $data['ftp'] ?? null,
                    'avg_hr' => $data['avg_hr'] ?? null,
                    'max_hr' => $data['max_hr'] ?? null,
                    'duration' => $data['duration'] ?? null,
                    'image_path' => $data['image_path'] ?? null,
                    'created_at' => $data['created_at']
                ]);
            } else {
                $stmt = $db->prepare("
                    UPDATE workouts 
                    SET bike_id = :bike_id, distance = :distance, avg_power = :avg_power, 
                        ftp = :ftp, avg_hr = :avg_hr, max_hr = :max_hr, duration = :duration, 
                        image_path = :image_path, created_at = :created_at 
                    WHERE id = :id AND user_id = :user_id
                ");
                $stmt->execute([
                    'id' => $id,
                    'user_id' => $userId,
                    'bike_id' => $data['bike_id'] ?? null,
                    'distance' => $data['distance'],
                    'avg_power' => $data['avg_power'] ?? null,
                    'ftp' => $data['ftp'] ?? null,
                    'avg_hr' => $data['avg_hr'] ?? null,
                    'max_hr' => $data['max_hr'] ?? null,
                    'duration' => $data['duration'] ?? null,
                    'image_path' => $data['image_path'] ?? null,
                    'created_at' => $data['created_at']
                ]);
            }

            // Synchronizacja tagów treningu
            self::syncTags($id, $tagIds);

            $db->commit();
            return true;
        } catch (\Exception $e) {
            error_log("Błąd w Workout::update: " . $e->getMessage());
            $db->rollBack();
            return false;
        }
    }

    // Usunięcie starych tagów i dodanie nowych
    private static function syncTags(int $workoutId, array $tagIds): void {
        $db = Database::getInstance();
        $db->prepare("DELETE FROM workout_tags WHERE workout_id = :workout_id")->execute(['workout_id' => $workoutId]);

        if (!empty($tagIds)) {
            $stmt = $db->prepare("INSERT INTO workout_tags (workout_id, tag_id) VALUES (:workout_id, :tag_id)");
            foreach ($tagIds as $tagId) {
                $stmt->execute(['workout_id' => $workoutId, 'tag_id' => (int)$tagId]);
            }
        }
    }

    public static function delete(int $id, int $userId, bool $isAdmin = false): bool {
        $db = Database::getInstance();

        // Usunięcie zdjęcia z dysku przed usunięciem rekordu
        $workout = self::find($id, $userId, $isAdmin);
        if ($workout && $workout['image_path']) {
            $filePath = __DIR__ . '/../../public/' . $workout['image_path'];
            if (file_exists($filePath) && is_file($filePath)) {
                unlink($filePath);
            }
        }

        if ($isAdmin) {
            $stmt = $db->prepare("DELETE FROM workouts WHERE id = :id");
            return $stmt->execute(['id' => $id]);
        } else {
            $stmt = $db->prepare("DELETE FROM workouts WHERE id = :id AND user_id = :user_id");
            return $stmt->execute(['id' => $id, 'user_id' => $userId]);
        }
    }

    public static function getByMonth(int $userId, string $yearMonth): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT w.*, b.name as bike_name FROM workouts w
            LEFT JOIN bikes b ON w.bike_id = b.id
            WHERE w.user_id = :user_id AND TO_CHAR(w.created_at, 'YYYY-MM') = :year_month
            ORDER BY w.created_at ASC
        ");
        $stmt->execute(['user_id' => $userId, 'year_month' => $yearMonth]);
        return $stmt->fetchAll();
    }

    public static function getByMonthAdmin(string $yearMonth): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT w.*, b.name as bike_name, u.username as user_name FROM workouts w
            LEFT JOIN bikes b ON w.bike_id = b.id
            LEFT JOIN users u ON w.user_id = u.id
            WHERE TO_CHAR(w.created_at, 'YYYY-MM') = :year_month
            ORDER BY w.created_at ASC
        ");
        $stmt->execute(['year_month' => $yearMonth]);
        return $stmt->fetchAll();
    }

    public static function getAllBikes(): array {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT * FROM bikes ORDER BY name ASC");
        return $stmt->fetchAll();
    }

}
