<?php

require_once 'instance.class.php';

class ClassSchedule {
    public int $id;
    public string $day;
    public string $startTime;
    public array $instances = [];

    public function __construct(int $id, string $day, string $startTime) {
        $this->id = $id;
        $this->day = $day;
        $this->startTime = $startTime;
    }

    static function buildExistsFilter(string $day, string $time): ?array {
        if ($day === 'all' && $time === 'all') return null;

        $timeRanges = [
            'morning'   => ['06:00', '12:00'],
            'afternoon' => ['12:00', '18:00'],
            'evening'   => ['18:00', '22:00'],
        ];

        $conditions = ['cs.class_id = classes.id'];
        $params = [];

        if ($day !== 'all') {
            $conditions[] = 'cs.day = ?';
            $params[] = $day;
        }

        if ($time !== 'all') {
            [$from, $to] = $timeRanges[$time];
            $conditions[] = 'cs.start_time >= ?';
            $conditions[] = 'cs.start_time < ?';
            array_push($params, $from, $to);
        }

        $conditions[] = '(ci.instance_date > ? OR (ci.instance_date = ? AND cs.start_time > ?))';
        array_push($params, date('Y-m-d'), date('Y-m-d'), date('H:i'));

        return [
            'condition' => 'EXISTS (SELECT 1 FROM class_schedule cs
                                    JOIN class_instances ci ON ci.schedule_id = cs.id
                                    WHERE ' . implode(' AND ', $conditions) . ')',
            'params'    => $params,
        ];
    }

    static function getByClass(PDO $db, string $classId): array {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT cs.id AS schedule_id, cs.day, cs.start_time,
                                ci.id AS instance_id, ci.spots_left, ci.instance_date
                              FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              WHERE cs.class_id = :class_id
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                              ORDER BY ci.instance_date ASC, cs.start_time ASC');
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);

        $schedules = [];
        while ($row = $stmt->fetch()) {
            $scheduleId = (int) $row['schedule_id'];
            if (!isset($schedules[$scheduleId])) {
                $schedules[$scheduleId] = new self($scheduleId, $row['day'], $row['start_time']);
            }
            $schedules[$scheduleId]->instances[] = new ClassInstance(
                (int) $row['instance_id'],
                $row['instance_date'],
                (int) $row['spots_left'],
                $row['start_time']
            );
        }
        return array_values($schedules);
    }

    static function getNext(PDO $db, string $classId): ?ClassInstance {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, ci.spots_left, ci.instance_date
                              FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              WHERE cs.class_id = :class_id
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                              ORDER BY ci.instance_date ASC, cs.start_time ASC
                              LIMIT 1');
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);
        $row = $stmt->fetch();
        return $row ? new ClassInstance((int) $row['instance_id'], $row['instance_date'], (int) $row['spots_left'], $row['start_time']) : null;
    }

    static function getNextBatch(PDO $db, array $classIds): array {
        if (empty($classIds)) return [];

        $today = date('Y-m-d');
        $now = date('H:i');
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));

        $stmt = $db->prepare(
            "SELECT cs.class_id, ci.id AS instance_id, ci.spots_left, ci.instance_date, cs.start_time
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
                    (int) $row['instance_id'], $row['instance_date'],
                    (int) $row['spots_left'], $row['start_time']
                );
            }
        }
        return $result;
    }
}
?>
