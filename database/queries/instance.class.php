<?php
require_once 'trainer.class.php';

class ClassInstance {
    public int $id;
    public string $instanceDate;
    public int $spotsLeft;
    public string $startTime;
    public string $trainerId;
    public int $duration;

    private ?Trainer $trainer = null;

    public function __construct(int $id, string $instanceDate, int $spotsLeft, string $startTime, string $trainerId = '', int $duration = 0) {
        $this->id = $id;
        $this->instanceDate = $instanceDate;
        $this->spotsLeft = $spotsLeft;
        $this->startTime = $startTime;
        $this->trainerId = $trainerId;
        $this->duration = $duration;
    }

    public function getTrainer(PDO $db): Trainer {
        if ($this->trainer === null)
            $this->trainer = Trainer::getByUserId($db, $this->trainerId);
        return $this->trainer;
    }

        static function getMaxEnrolledByInstance(PDO $db, $classId){
        $today = date('Y-m-d');
        $now = date('H:i');
        $stmt = $db->prepare(
                'SELECT MAX(
                    (SELECT COUNT(*) FROM enrollments WHERE instance_id = ci.id)
                ) AS max_enrolled
                FROM class_instances ci
                WHERE ci.class_id = ?
                    AND (ci.instance_date > ?
                    OR (ci.instance_date = ? AND ci.start_time > ?))'
            );
        $stmt->execute([$classId, $today, $today, $now]);
        return $stmt->fetch();
    }

    static function generateForAll(PDO $db): void {
        $days = ['monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4,
                    'friday' => 5, 'saturday' => 6, 'sunday' => 7];

        $today = date('Y-m-d');
        $now = date('H:i');

        try {
            $schedules = $db->query(
                'SELECT cs.*, c.trainer_id, c.duration
                    FROM class_schedule cs
                    JOIN classes c ON c.id = cs.class_id'
            )->fetchAll();
            $db->beginTransaction();

            foreach ($schedules as $schedule) {
                $targetDay = $days[$schedule['weekday']];
                $currentDay = (int) date('N');
                $diff = ($targetDay - $currentDay + 7) % 7;

                if ($diff === 0 && $now >= $schedule['start_time']) $diff = 7;

                $date = date('Y-m-d', strtotime("+$diff days"));

                $stmt = $db->prepare(
                    'SELECT COUNT(*) AS cnt FROM class_instances
                        WHERE class_id = ? AND instance_date = ? AND start_time = ?'
                );
                $stmt->execute([$schedule['class_id'], $date, $schedule['start_time']]);
                $row = $stmt->fetch();

                if ($row['cnt'] > 0) continue;

                $stmt = $db->prepare(
                    'INSERT OR IGNORE INTO class_instances (class_id, instance_date, trainer_id, start_time, duration)
                        VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$schedule['class_id'], $date, $schedule['trainer_id'], $schedule['start_time'], $schedule['duration']]);
            }

            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
        }
    }

    static function deleteFutureByClass(PDO $db, string $classId): void {
        $today = date('Y-m-d');
        $now = date('H:i');
        $db->prepare(
            'DELETE FROM class_instances
                WHERE class_id = ?
                AND (instance_date > ?
                    OR (instance_date = ? AND start_time > ?))'
        )->execute([$classId, $today, $today, $now]);
    }

    static function deleteFutureBySlot(PDO $db, string $classId, string $weekday, string $startTime): void {
        $dayMap = ['sunday'=>0,'monday'=>1,'tuesday'=>2,'wednesday'=>3,'thursday'=>4,'friday'=>5,'saturday'=>6];
        $dayNum = $dayMap[$weekday] ?? -1;
        $today = date('Y-m-d');
        $now = date('H:i');
        $db->prepare(
            'DELETE FROM class_instances
                WHERE class_id = ?
                    AND start_time = ?
                    AND CAST(strftime(\'%w\', instance_date) AS INTEGER) = ?
                    AND (instance_date > ?
                    OR (instance_date = ? AND start_time > ?))'
        )->execute([$classId, $startTime, $dayNum, $today, $today, $now]);
    }

    static function getById(PDO $db, int $id): ?self {
        $stmt = $db->prepare(
            'SELECT id, instance_date, available_spots, start_time, trainer_id, duration
                FROM class_instances WHERE id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return new self((int)$row['id'], $row['instance_date'], (int)$row['available_spots'], $row['start_time'], $row['trainer_id'], (int)$row['duration']);
    }

    static function getSpotsLeft(PDO $db, int $instanceId): int {
        $stmt = $db->prepare('SELECT available_spots FROM class_instances WHERE id = ?');
        $stmt->execute([$instanceId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['available_spots'] : 0;
    }

    static function getEnrolledUsers(PDO $db, int $instanceId): array {
        $stmt = $db->prepare(
            'SELECT u.id, u.username, u.name
                FROM enrollments e
                JOIN users u ON u.id = e.user_id
                    WHERE e.instance_id = ?
                    ORDER BY e.enrolled_at'
        );
        $stmt->execute([$instanceId]);
        return $stmt->fetchAll();
    }

    static function getPastByClass(PDO $db, string $classId): array {
        $today = date('Y-m-d');
        $now = date('H:i');
        $stmt = $db->prepare(
            'SELECT id, instance_date, available_spots, start_time, trainer_id, duration
                FROM class_instances
                WHERE class_id = ?
                    AND (instance_date < ? OR (instance_date = ? AND start_time <= ?))
                ORDER BY instance_date DESC, start_time DESC'
        );
        $stmt->execute([$classId, $today, $today, $now]);
        return array_map(
            fn($instance) => new self((int)$instance['id'], $instance['instance_date'], (int)$instance['available_spots'], $instance['start_time'], $instance['trainer_id'], (int)$instance['duration']),
            $stmt->fetchAll()
        );
    }

    static function updateTrainer(PDO $db, string $classId, string $trainerId): void {
        $today = date('Y-m-d');
        $now = date('H:i');
        $db->prepare(
            'UPDATE class_instances
                SET trainer_id = ?
                WHERE class_id = ?
                AND (instance_date > ?
                    OR (instance_date = ? AND start_time > ?))'
        )->execute([$trainerId, $classId, $today, $today, $now]);
    }

    static function updateCapacity(PDO $db, string $classId, int $capacity) {
        $today = date('Y-m-d');
        $now = date('H:i');
        $db->prepare(
            'UPDATE class_instances
                SET available_spots = ? - (
                    SELECT COUNT(*) FROM enrollments WHERE instance_id = class_instances.id
                )
                WHERE class_id = ?
                AND (instance_date > ?
                    OR (instance_date = ? AND start_time > ?))'
        )->execute([$capacity, $classId, $today, $today, $now]);
    }
}
?>
