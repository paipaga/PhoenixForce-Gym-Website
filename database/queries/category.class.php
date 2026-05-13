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
}
?>
