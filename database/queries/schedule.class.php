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

    static function deleteSlot(PDO $db, string $classId, string $weekday, string $startTime): void {
        $db->prepare('DELETE FROM class_schedule WHERE class_id = ? AND weekday = ? AND start_time = ?')
           ->execute([$classId, $weekday, $startTime]);
    }

    static function deduplicateSlot(PDO $db, string $classId, string $weekday, string $startTime): void {
        $db->prepare(
            'DELETE FROM class_schedule
             WHERE class_id = ? AND weekday = ? AND start_time = ?
               AND id NOT IN (
                   SELECT MIN(id) FROM class_schedule
                   WHERE class_id = ? AND weekday = ? AND start_time = ?
               )'
        )->execute([$classId, $weekday, $startTime, $classId, $weekday, $startTime]);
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

        $stmt = $db->prepare(
            'SELECT id, instance_date, available_spots, start_time, trainer_id, duration
             FROM class_instances
             WHERE class_id = :class_id
               AND (instance_date > :today
                   OR (instance_date = :today AND start_time > :now))
             ORDER BY instance_date ASC, start_time ASC'
        );
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);

        $schedules = [];
        while ($row = $stmt->fetch()) {
            $startTime = $row['start_time'];
            if (!isset($schedules[$startTime])) {
                $schedules[$startTime] = new self(0, '', $startTime);
            }
            $schedules[$startTime]->instances[] = new ClassInstance(
                (int) $row['id'],
                $row['instance_date'],
                (int) $row['available_spots'],
                $row['start_time'],
                $row['trainer_id'],
                (int) $row['duration']
            );
        }
        return array_values($schedules);
    }

}
?>
