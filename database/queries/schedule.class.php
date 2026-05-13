<?php

class Schedule {
    public int $id;
    public string $classId;
    public string $day;
    public string $startTime;

    public function __construct(int $id, string $classId, string $day, string $startTime) {
        $this->id = $id;
        $this->classId = $classId;
        $this->day = $day;
        $this->startTime = $startTime;
    }

    static function generateForAll(PDO $db): void {
        $days = ['monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4,
                 'friday' => 5, 'saturday' => 6, 'sunday' => 7];

        $today = date('Y-m-d');
        $now = date('H:i');

        $schedules = $db->query('SELECT * FROM class_schedule')->fetchAll();

        foreach ($schedules as $schedule) {
            $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM class_instances ci
                                  JOIN class_schedule cs ON cs.id = ci.schedule_id
                                  WHERE ci.schedule_id = ?
                                    AND (ci.instance_date > ?
                                        OR (ci.instance_date = ? AND cs.start_time > ?))');
            $stmt->execute([$schedule['id'], $today, $today, $now]);
            $row = $stmt->fetch();

            if ($row['cnt'] > 0) continue;

            $targetDay = $days[$schedule['day']];
            $currentDay = (int) date('N');
            $diff = ($targetDay - $currentDay + 7) % 7;

            if ($diff === 0 && $now >= $schedule['start_time']) {
                $diff = 7;
            }

            $date = date('Y-m-d', strtotime("+$diff days"));

            $stmt = $db->prepare('INSERT OR IGNORE INTO class_instances (schedule_id, instance_date) VALUES (?, ?)');
            $stmt->execute([$schedule['id'], $date]);
        }
    }
}
?>
