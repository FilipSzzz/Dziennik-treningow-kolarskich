<?php

namespace App\Models;

use App\Core\Database;

class User {

    // Wyszukanie po nazwie użytkownika
    public static function findByUsername(string $username): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        return $user ?: null;
    }
    
    public static function findById(int $id): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function create(string $username, string $password): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
        // Hashowanie hasła
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            return $stmt->execute([
                'username' => $username,
                'password' => $hash
            ]);
        } catch (\PDOException $e) {
            return false;
        }
    }

    public static function getAll(): array {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT id, username, role FROM users ORDER BY username ASC");
        return $stmt->fetchAll();
    }

    public static function getAllWithStats(): array {
        $db = Database::getInstance();
        $stmt = $db->query("
            SELECT u.id, u.username, u.role, 
                   COUNT(w.id) as workouts_count, 
                   COALESCE(SUM(w.distance), 0) as total_distance
            FROM users u
            LEFT JOIN workouts w ON u.id = w.user_id
            GROUP BY u.id
            ORDER BY u.username ASC
        ");
        return $stmt->fetchAll();
    }

    public static function updateRole(int $id, string $role): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE users SET role = :role WHERE id = :id");
        return $stmt->execute(['role' => $role, 'id' => $id]);
    }

    public static function delete(int $id): bool {
        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            // Najpierw usunięcie treningów użytkownika
            $stmt = $db->prepare("SELECT id FROM workouts WHERE user_id = :user_id");
            $stmt->execute(['user_id' => $id]);
            $workouts = $stmt->fetchAll();
            foreach ($workouts as $w) {
                \App\Models\Workout::delete((int)$w['id'], $id, true);
            }

            $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute(['id' => $id]);

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            return false;
        }
    }
}
