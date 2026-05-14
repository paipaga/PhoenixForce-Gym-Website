<?php

class Enrollment {
    public string $userId;
    public int $instanceId;
    public string $enrolledAt;

    public function __construct(string $userId, int $instanceId, string $enrolledAt) {
        $this->userId = $userId;
        $this->instanceId = $instanceId;
        $this->enrolledAt = $enrolledAt;
    }

    static function getUserInstanceIds(PDO $db, string $userId): array {
        $stmt = $db->prepare('SELECT instance_id FROM enrollments WHERE user_id = ?');
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(), 'instance_id');
    }

    static function enroll(PDO $db, string $userId, int $instanceId): bool {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare('SELECT available_spots FROM class_instances WHERE id = ?');
            $stmt->execute([$instanceId]);
            $row = $stmt->fetch();
            if (!$row || $row['available_spots'] <= 0) {
                $db->rollBack();
                return false;
            }
            $stmt = $db->prepare('INSERT INTO enrollments (user_id, instance_id, enrolled_at) VALUES (?, ?, ?)');
            $stmt->execute([$userId, $instanceId, date('Y-m-d H:i:s')]);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            return false;
        }
    }

    static function unenroll(PDO $db, string $userId, int $instanceId): void {
        $stmt = $db->prepare('DELETE FROM enrollments WHERE user_id = ? AND instance_id = ?');
        $stmt->execute([$userId, $instanceId]);
    }
}
?>
