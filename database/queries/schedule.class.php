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

    static function getNext(PDO $db, string $classId): ?ClassInstance {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.*, cs.start_time
                              FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              WHERE cs.class_id = :class_id
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                              ORDER BY ci.instance_date ASC, cs.start_time ASC
                              LIMIT 1');
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);
        $row = $stmt->fetch();
        return $row ? new ClassInstance((int) $row['id'], $row['instance_date'], (int) $row['available_spots'], $row['start_time']) : null;
    }

    static function getNextBatch(PDO $db, array $classIds): array {
        if (empty($classIds)) return [];

        $today = date('Y-m-d');
        $now = date('H:i');
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));

        $stmt = $db->prepare(
            "SELECT ci.*, cs.class_id, cs.start_time
             FROM class_schedule cs
             JOIN class_instances ci ON ci.schedule_id = cs.id
             WHERE cs.class_id IN ($placeholders)
               AND (ci.instance_date > ? OR (ci.instance_date = ? AND cs.start_time > ?))
             ORDER BY ci.instance_date ASC, cs.start_time ASC"
        );
        $stmt->execute([...$classIds, $today, $today, $now]);

        $result = [];
        while ($row = $stmt->fetch()) {
            if (!isset($result[$row['class_id']])) {
                $result[$row['class_id']] = new ClassInstance(
                    (int) $row['id'], $row['instance_date'],
                    (int) $row['available_spots'], $row['start_time']
                );
            }
        }
        return $result;
    }
}
?>
