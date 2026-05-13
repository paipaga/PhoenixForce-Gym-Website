<?php

require_once 'schedule.class.php';

class ClassInstance {
    public int $id;
    public string $instanceDate;
    public int $spotsLeft;
    public Schedule $schedule;

    public function __construct(int $id, string $instanceDate, int $spotsLeft, Schedule $schedule) {
        $this->id = $id;
        $this->instanceDate = $instanceDate;
        $this->spotsLeft = $spotsLeft;
        $this->schedule = $schedule;
    }

    private static function fromRow(array $row): self {
        $schedule = new Schedule(
            (int) $row['schedule_id'],
            $row['class_id'],
            $row['day'],
            $row['start_time']
        );
        return new self(
            (int) $row['instance_id'],
            $row['instance_date'],
            (int) $row['spots_left'],
            $schedule
        );
    }

    static function getByClass(PDO $db, string $classId): array {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, cs.id AS schedule_id,
                                cs.class_id, cs.day, cs.start_time,
                                ci.spots_left, ci.instance_date
                            FROM class_schedule cs
                            JOIN class_instances ci ON ci.schedule_id = cs.id
                            WHERE cs.class_id = :class_id
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                            ORDER BY ci.instance_date ASC, cs.start_time ASC');
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);

        $instances = [];
        while ($row = $stmt->fetch()) {
            $instances[] = self::fromRow($row);
        }
        return $instances;
    }

    static function getNext(PDO $db, string $classId): ?self {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, cs.id AS schedule_id,
                                cs.class_id, cs.day, cs.start_time,
                                ci.spots_left, ci.instance_date
                              FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              WHERE cs.class_id = :class_id
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                              ORDER BY ci.instance_date ASC, cs.start_time ASC
                              LIMIT 1');
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    static function getSpotsLeft(PDO $db, int $instanceId): int {
        $stmt = $db->prepare('SELECT spots_left FROM class_instances WHERE id = ?');
        $stmt->execute([$instanceId]);
        $row = $stmt->fetch();
        return (int) $row['spots_left'];
    }
}
?>
