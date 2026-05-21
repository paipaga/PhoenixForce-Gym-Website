<?php

class ClassInstance {
    public int $id;
    public string $instanceDate;
    public int $spotsLeft;
    public string $startTime;

    public function __construct(int $id, string $instanceDate, int $spotsLeft, string $startTime) {
        $this->id = $id;
        $this->instanceDate = $instanceDate;
        $this->spotsLeft = $spotsLeft;
        $this->startTime = $startTime;
    }

    static function generateForAll(PDO $db): void {
        $days = ['monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4,
                 'friday' => 5, 'saturday' => 6, 'sunday' => 7];

        $today = date('Y-m-d');
        $now = date('H:i');

        try {
            $schedules = $db->query('SELECT * FROM class_schedule')->fetchAll();
            $db->beginTransaction();

            foreach ($schedules as $schedule) {
                $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM class_instances ci
                                      JOIN class_schedule cs ON cs.id = ci.schedule_id
                                      WHERE ci.schedule_id = ?
                                        AND (ci.instance_date > ?
                                            OR (ci.instance_date = ? AND cs.start_time > ?))');
                $stmt->execute([$schedule['id'], $today, $today, $now]);
                $row = $stmt->fetch();

                if ($row['cnt'] > 0) continue;

                $targetDay = $days[$schedule['weekday']];
                $currentDay = (int) date('N');
                $diff = ($targetDay - $currentDay + 7) % 7;

                if ($diff === 0 && $now >= $schedule['start_time']) $diff = 7;

                $date = date('Y-m-d', strtotime("+$diff days"));

                $stmt = $db->prepare('INSERT OR IGNORE INTO class_instances (schedule_id, instance_date) VALUES (?, ?)');
                $stmt->execute([$schedule['id'], $date]);
            }

            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
        }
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
}
?>
