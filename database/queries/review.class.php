<?php

class Review {
    public int $id;
    public string $classId;
    public string $userId;
    public string $username;
    public string $userName;
    public int $rating;
    public string $comment;
    public string $createdAt;

    public function __construct(
        int $id, string $classId, string $userId,
        string $username, string $userName,
        int $rating, string $comment, string $createdAt
    ) {
        $this->id = $id;
        $this->classId = $classId;
        $this->userId = $userId;
        $this->username = $username;
        $this->userName = $userName;
        $this->rating = $rating;
        $this->comment = $comment;
        $this->createdAt = $createdAt;
    }

    private static function fromRow(array $row): self {
        return new self(
            (int) $row['id'],
            $row['class_id'],
            $row['user_id'],
            $row['username'],
            $row['user_name'],
            (int) $row['rating'],
            $row['comment'],
            $row['created_at']
        );
    }

    static function getByClass(PDO $db, string $classId): array {
        $stmt = $db->prepare(
            'SELECT r.*, u.username, u.name AS user_name
                FROM reviews r
                JOIN users u ON u.id = r.user_id
                    WHERE r.class_id = ?
                ORDER BY r.created_at DESC'
        );
        $stmt->execute([$classId]);
        $reviews = [];
        while ($row = $stmt->fetch()) {
            $reviews[] = self::fromRow($row);
        }
        return $reviews;
    }

    static function getUserReview(PDO $db, string $classId, string $userId): ?self {
        $stmt = $db->prepare(
            'SELECT r.*, u.username, u.name AS user_name
                FROM reviews r
                JOIN users u ON u.id = r.user_id
                    WHERE r.class_id = ? AND r.user_id = ?'
        );
        $stmt->execute([$classId, $userId]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    static function add(PDO $db, string $classId, string $userId, int $rating, string $comment): bool {
        try {
            $stmt = $db->prepare(
                'INSERT INTO reviews (class_id, user_id, rating, comment, created_at)
                    VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$classId, $userId, $rating, $comment, date('Y-m-d H:i:s')]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    static function delete(PDO $db, int $id): void {
        $db->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
    }
}
?>
