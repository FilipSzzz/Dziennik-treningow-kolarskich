<?php

namespace App\Models;

use App\Core\Database;

class Tag {

    public static function getAll(): array {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT * FROM tags ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    // Wyszukanie tagu po ID
    public static function find(int $id): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM tags WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $tag = $stmt->fetch();
        return $tag ?: null;
    }

    public static function create(string $name): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO tags (name) VALUES (:name)");
        try {
            return $stmt->execute(['name' => $name]);
        } catch (\PDOException $e) {
            return false;
        }
    }

    public static function update(int $id, string $name): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE tags SET name = :name WHERE id = :id");
        try {
            return $stmt->execute(['id' => $id, 'name' => $name]);
        } catch (\PDOException $e) {
            return false;
        }
    }

    public static function delete(int $id): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM tags WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
