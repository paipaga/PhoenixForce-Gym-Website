<?php

class Trainer {
    public string $userId;
    public string $bio;
    public string $name;
    public string $username;

    public function __construct(string $userId, string $bio, string $name = '', string $username = '') {
        $this->userId = $userId;
        $this->bio = $bio;
        $this->name = $name;
        $this->username = $username;
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT trainers.user_id, trainers.bio, users.name, users.username
                              FROM trainers JOIN users ON users.id = trainers.user_id');
        $stmt->execute();
        $trainers = [];
        while ($row = $stmt->fetch()) {
            $trainers[] = new self($row['user_id'], $row['bio'], $row['name'], $row['username']);
        }
        return $trainers;
    }

    static function getByUserId(PDO $db, string $userId): ?self {
        $stmt = $db->prepare('SELECT * FROM trainers WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? new self($row['user_id'], $row['bio']) : null;
    }

    static function getSpecializations(PDO $db, string $userId): array {
        $stmt = $db->prepare('SELECT category_name FROM trainer_specializations WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(), 'category_name');
    }

    static function updateBio(PDO $db, string $userId, string $bio): void {
        $stmt = $db->prepare('UPDATE trainers SET bio = ? WHERE user_id = ?');
        $stmt->execute([$bio, $userId]);
    }

    static function updateSpecializations(PDO $db, string $userId, array $specializations): void {
        $stmt = $db->prepare('DELETE FROM trainer_specializations WHERE user_id = ?');
        $stmt->execute([$userId]);
        $stmt = $db->prepare('INSERT INTO trainer_specializations (user_id, category_name) VALUES (?, ?)');
        foreach ($specializations as $spec) {
            $stmt->execute([$userId, $spec]);
        }
    }
}
?>
