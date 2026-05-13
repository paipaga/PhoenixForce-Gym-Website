<?php

class Category {
    public string $name;

    public function __construct(string $name) {
        $this->name = $name;
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT name FROM categories');
        $stmt->execute();
        $categories = [];
        while ($row = $stmt->fetch()) {
            $categories[] = new self($row['name']);
        }
        return $categories;
    }

    static function buildExistsFilter(string $category): ?array {
        if ($category === 'all') return null;
        return [
            'condition' => 'EXISTS (SELECT 1 FROM class_categories cc
                                    WHERE cc.class_id = classes.id AND cc.category_name = ?)',
            'params'    => [$category],
        ];
    }

    static function getByClass(PDO $db, string $classId): array {
        $stmt = $db->prepare('SELECT category_name FROM class_categories WHERE class_id = ?');
        $stmt->execute([$classId]);
        return array_map(fn($row) => new self($row['category_name']), $stmt->fetchAll());
    }

    static function getByTrainer(PDO $db, string $userId): array {
        $stmt = $db->prepare('SELECT category_name FROM trainer_specializations WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_map(fn($row) => new self($row['category_name']), $stmt->fetchAll());
    }
}
?>
