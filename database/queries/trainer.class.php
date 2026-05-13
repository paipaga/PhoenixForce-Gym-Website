<?php

require_once 'user.class.php';
require_once 'category.class.php';

class Trainer extends User {
    public string $bio;
    public array $specializations = [];

    public function __construct(
        string $id, string $username, string $name, string $birthday,
        string $email, string $phone, string $password, int $adm,
        string $bio
    ) {
        parent::__construct($id, $username, $name, $birthday, $email, $phone, $password, $adm);
        $this->bio = $bio;
    }

    private static function fromRow(array $row): self {
        return new self(
            $row['id'], $row['username'], $row['name'], $row['birthday'],
            $row['email'], $row['phone'], $row['password'], (int) $row['adm'],
            $row['bio']
        );
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT users.*, trainers.bio
                              FROM trainers JOIN users ON users.id = trainers.user_id');
        $stmt->execute();

        $trainers = [];
        while ($row = $stmt->fetch()) {
            $trainer = self::fromRow($row);
            $trainer->specializations = Category::getByTrainer($db, $row['id']);
            $trainers[] = $trainer;
        }
        return $trainers;
    }

    static function getByUserId(PDO $db, string $userId): ?self {
        $stmt = $db->prepare('SELECT users.*, trainers.bio
                              FROM trainers JOIN users ON users.id = trainers.user_id
                              WHERE trainers.user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $trainer = self::fromRow($row);
        $trainer->specializations = Category::getByTrainer($db, $userId);
        return $trainer;
    }

    static function getByClassId(PDO $db, string $classId): self {
        $stmt = $db->prepare('SELECT users.*, trainers.bio
                              FROM trainers
                              JOIN users ON users.id = trainers.user_id
                              JOIN classes ON classes.trainer_id = trainers.user_id
                              WHERE classes.id = ?');
        $stmt->execute([$classId]);
        $row = $stmt->fetch();

        $trainer = self::fromRow($row);
        $trainer->specializations = Category::getByTrainer($db, $row['id']);
        return $trainer;
    }

    static function buildExistsFilter(string $trainerId): ?array {
        if ($trainerId === 'all') return null;
        return [
            'condition' => 'classes.trainer_id = ?',
            'params'    => [$trainerId],
        ];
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
