<?php

require_once 'trainer.class.php';
require_once 'instance.class.php';

class ClassModel {
    public string $id;
    public string $name;
    
    public Trainer $trainer;

    public ?string $image;
    public int $duration;
    public int $capacity;
    public string $descriptionShort;
    public string $descriptionLong;
    public string $difficulty;
    public array $schedule = [];
    public array $enrolled = [];
    public ?ClassInstance $nextSlot = null;

    public function __construct(
        string $id, string $name, Trainer $trainer, ?string $image,
        int $duration, int $capacity, string $descriptionShort,
        string $descriptionLong, string $difficulty
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->trainer = $trainer;
        $this->image = $image;
        $this->duration = $duration;
        $this->capacity = $capacity;
        $this->descriptionShort = $descriptionShort;
        $this->descriptionLong = $descriptionLong;
        $this->difficulty = $difficulty;
    }

    private static function fromRow(array $row): self {
        $trainer = new Trainer(
            $row['trainer_id'],
            $row['bio'] ?? '',
            $row['trainer_name'] ?? '',
            $row['trainer_username'] ?? ''
        );
        return new self(
            $row['class_id'],
            $row['class_name'],
            $trainer,
            $row['image'] ?? null,
            (int) $row['duration'],
            (int) $row['capacity'],
            $row['description_short'],
            $row['description_long'] ?? '',
            $row['difficulty']
        );
    }

    static function getAll(PDO $db, array $filters = []): array {
        $category = $filters['category'] ?? 'all';
        $trainer = $filters['trainer'] ?? 'all';
        $day = $filters['day'] ?? 'all';
        $time = $filters['time'] ?? 'all';

        $today = date('Y-m-d');
        $now   = date('H:i');

        $where = ['1=1'];
        $params = [];

        if ($category !== 'all') {
            $where[] = 'EXISTS (SELECT 1 FROM class_categories cc
                                WHERE cc.class_id = classes.id
                                AND cc.category_name = ?)';
            $params[] = $category;
        }

        if ($trainer !== 'all') {
            $where[] = 'classes.trainer_id = ?';
            $params[] = $trainer;
        }

        if ($day !== 'all' || $time !== 'all') {
            $timeRanges = [
                'morning'   => ['06:00', '12:00'],
                'afternoon' => ['12:00', '18:00'],
                'evening'   => ['18:00', '22:00'],
            ];

            $conditions = ['cs.class_id = classes.id'];

            if ($day !== 'all') {
                $conditions[] = 'cs.day = ?';
                $params[] = $day;
            }

            if ($time !== 'all') {
                $range = $timeRanges[$time];
                $conditions[] = 'cs.start_time >= ?';
                $conditions[] = 'cs.start_time < ?';
                array_push($params, $range[0], $range[1]);
            }

            $conditions[] = '(ci.instance_date > ? OR (ci.instance_date = ? AND cs.start_time > ?))';
            array_push($params, $today, $today, $now);

            $where[] = 'EXISTS (SELECT 1 FROM class_schedule cs
                                JOIN class_instances ci ON ci.schedule_id = cs.id
                                WHERE ' . implode(' AND ', $conditions) . ')';
        }

        $sql = 'SELECT classes.id AS class_id, classes.name AS class_name, classes.image,
                    classes.duration, classes.capacity, classes.description_short,
                    classes.difficulty, classes.trainer_id,
                    users.name AS trainer_name, users.username AS trainer_username
                FROM classes
                JOIN users ON users.id = classes.trainer_id
                WHERE ' . implode(' AND ', $where);

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $classes = [];
        while ($row = $stmt->fetch()) {
            $classes[] = self::fromRow($row);
        }
        return $classes;
    }

    static function getById(PDO $db, string $id): ?self {
        $stmt = $db->prepare('SELECT classes.id AS class_id, classes.name AS class_name,
                                classes.image, classes.duration, classes.capacity,
                                classes.description_short, classes.description_long,
                                classes.difficulty, classes.trainer_id,
                                users.name AS trainer_name, users.username AS trainer_username,
                                trainers.bio
                            FROM classes
                            JOIN users ON users.id = classes.trainer_id
                            JOIN trainers ON trainers.user_id = classes.trainer_id
                            WHERE classes.id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    static function getByTrainer(PDO $db, string $trainerId): array {
        $stmt = $db->prepare('SELECT classes.id AS class_id, classes.name AS class_name,
                                classes.image, classes.duration, classes.capacity,
                                classes.description_short, classes.difficulty,
                                classes.trainer_id,
                                users.name AS trainer_name, users.username AS trainer_username
                              FROM classes
                              JOIN users ON users.id = classes.trainer_id
                              WHERE classes.trainer_id = ?');
        $stmt->execute([$trainerId]);
        $classes = [];
        while ($row = $stmt->fetch()) {
            $classes[] = self::fromRow($row);
        }
        return $classes;
    }

    static function getSchedule(PDO $db, string $classId): array {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, cs.day, cs.start_time,
                                ci.spots_left, ci.instance_date
                            FROM class_schedule cs
                            JOIN class_instances ci ON ci.schedule_id = cs.id
                            WHERE cs.class_id = :class_id
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                            ORDER BY ci.instance_date ASC, cs.start_time ASC');
        $stmt->execute([':class_id' => $classId, ':today' => $today, ':now' => $now]);
        return $stmt->fetchAll();
    }

    static function getNextInstance(PDO $db, string $classId): ?array {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, cs.day, cs.start_time,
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
        return $row ?: null;
    }

    static function generateInstances(PDO $db): void {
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

    static function getSpotsLeft(PDO $db, int $instanceId): int {
        $stmt = $db->prepare('SELECT spots_left FROM class_instances WHERE id = ?');
        $stmt->execute([$instanceId]);
        $row = $stmt->fetch();
        return (int) $row['spots_left'];
    }
}
?>
