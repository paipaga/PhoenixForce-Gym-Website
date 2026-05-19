<?php

require_once 'instance.class.php';

class ClassSchedule {
    public int $id;
    public string $weekday;
    public string $startTime;
    public array $instances = [];

    public function __construct(int $id, string $weekday, string $startTime) {
        $this->id = $id;
        $this->weekday = $weekday;
        $this->startTime = $startTime;
    }

    static function deleteByClass(PDO $db, string $classId): void {
        $db->prepare('DELETE FROM class_schedule WHERE class_id = ?')->execute([$classId]);
    }

    static function addSlot(PDO $db, string $classId, string $weekday, string $startTime): void {
        $db->prepare('INSERT INTO class_schedule (class_id, weekday, start_time) VALUES (?, ?, ?)')->execute([$classId, $weekday, $startTime]);
    }

    static function getRawByClass(PDO $db, string $classId): array {
        $stmt = $db->prepare('SELECT id, weekday, start_time FROM class_schedule WHERE class_id = ? ORDER BY weekday, start_time');
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }

    static function getByClass(PDO $db, string $classId): array {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT cs.*, ci.id AS instance_id, ci.available_spots, ci.instance_date
                              FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              WHERE cs.class_id = :class_id
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                              ORDER BY ci.instance_date ASC, cs.start_time ASC');
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);

        $schedules = [];
        while ($row = $stmt->fetch()) {
            $scheduleId = (int) $row['id'];
            if (!isset($schedules[$scheduleId])) {
                $schedules[$scheduleId] = new self($scheduleId, $row['weekday'], $row['start_time']);
            }
            $schedules[$scheduleId]->instances[] = new ClassInstance(
                (int) $row['instance_id'],
                $row['instance_date'],
                (int) $row['available_spots'],
                $row['start_time']
            );
        }
        return array_values($schedules);
    }

}
?>
