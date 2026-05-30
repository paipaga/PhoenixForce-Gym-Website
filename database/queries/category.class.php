<?php

class Category {
    public string $name;

    public function __construct(string $name) {
        $this->name = $name;
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT name FROM categories ORDER BY name');
        $stmt->execute();
        $categories = [];
        while ($row = $stmt->fetch()) {
            $categories[] = new self($row['name']);
        }
        return $categories;
    }

    static function getByClass(PDO $db, string $classId): array {
        $stmt = $db->prepare('SELECT category_name FROM class_categories WHERE class_id = ?');
        $stmt->execute([$classId]);
        return array_map(fn($row) => new self($row['category_name']), $stmt->fetchAll());
    }

    static function deleteByClass(PDO $db, string $classId): void {
        $db->prepare('DELETE FROM class_categories WHERE class_id = ?')->execute([$classId]);
    }

    static function addToClass(PDO $db, string $classId, string $categoryName): void {
        $db->prepare('INSERT INTO class_categories (class_id, category_name) VALUES (?, ?)')->execute([$classId, $categoryName]);
    }

    static function getByTrainer(PDO $db, string $userId): array {
        $stmt = $db->prepare('SELECT category_name FROM trainer_specializations WHERE user_id = ? ORDER BY category_name');
        $stmt->execute([$userId]);
        return array_map(fn($row) => new self($row['category_name']), $stmt->fetchAll());
    }

    static function create(PDO $db, string $name): void {
        $db->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
    }

    static function delete(PDO $db, string $name): void {
        $db->prepare('DELETE FROM categories WHERE name = ?')->execute([$name]);
    }
}
?>
