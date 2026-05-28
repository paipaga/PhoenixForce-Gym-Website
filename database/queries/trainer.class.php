<?php

require_once 'user.class.php';
require_once 'category.class.php';

class Trainer extends User {
    public string $bio;
    private ?array $specializations = null;

    public function __construct(
        string $id, string $username, string $name, string $birthday,
        string $email, string $phone, string $password, bool $isAdmin,
        string $bio
    ) {
        parent::__construct($id, $username, $name, $birthday, $email, $phone, $password, $isAdmin);
        $this->bio = $bio;
    }

    public function getSpecializations(PDO $db): array {
        if ($this->specializations === null) {
            $this->specializations = Category::getByTrainer($db, $this->id);
        }
        return $this->specializations;
    }

    private static function fromRow(array $row): self {
        return new self(
            $row['id'], $row['username'], $row['name'], $row['birthday'],
            $row['email'], $row['phone'], $row['password'], (bool) $row['is_admin'],
            $row['bio']
        );
    }

    static function getAll(PDO $db): array {
        $stmt = $db->prepare('SELECT users.*, trainers.bio
                              FROM trainers JOIN users ON users.id = trainers.user_id
                              WHERE users.deleted = 0
                              ORDER BY users.name');
        $stmt->execute();

        $trainers = [];
        while ($row = $stmt->fetch()) {
            $trainers[] = self::fromRow($row);
        }
        return $trainers;
    }

    static function getAllDeleted(PDO $db): array {
        $stmt = $db->prepare('SELECT users.*, trainers.bio
                              FROM trainers JOIN users ON users.id = trainers.user_id
                              WHERE users.deleted = 1
                              ORDER BY users.name');
        $stmt->execute();

        $trainers = [];
        while ($row = $stmt->fetch()) {
            $trainer = self::fromRow($row);
            $trainer->isDeleted = true;
            $trainers[] = $trainer;
        }
        return $trainers;
    }

    static function getByUserId(PDO $db, string $userId): ?self {
        $stmt = $db->prepare('SELECT users.*, trainers.bio
                              FROM trainers JOIN users ON users.id = trainers.user_id
                              WHERE trainers.user_id = ? AND users.deleted = 0');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return self::fromRow($row);
    }

    static function getByInstanceId(PDO $db, int $instanceId): ?self {
        $stmt = $db->prepare('SELECT users.*, trainers.bio FROM class_instances
            JOIN trainers ON trainers.user_id = class_instances.trainer_id
            JOIN users ON users.id = trainers.user_id
            WHERE class_instances.id = ?');
        $stmt->execute([$instanceId]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    static function create(PDO $db, string $userId): void {
        $db->prepare('INSERT INTO trainers (user_id, bio) VALUES (?, ?)')->execute([$userId, '']);
    }

    static function delete(PDO $db, string $userId): void {
        $db->prepare('DELETE FROM trainers WHERE user_id = ?')->execute([$userId]);
    }

    static function updateBio(PDO $db, string $userId, string $bio): void {
        $stmt = $db->prepare('UPDATE trainers SET bio = ? WHERE user_id = ?');
        $stmt->execute([$bio, $userId]);
    }

    static function updateSpecializations(PDO $db, string $userId, array $specializations): void {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare('DELETE FROM trainer_specializations WHERE user_id = ?');
            $stmt->execute([$userId]);
            $stmt = $db->prepare('INSERT INTO trainer_specializations (user_id, category_name) VALUES (?, ?)');
            foreach ($specializations as $spec) {
                $stmt->execute([$userId, $spec]);
            }
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}
?>
