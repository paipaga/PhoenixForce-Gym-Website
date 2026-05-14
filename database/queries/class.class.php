<?php

require_once 'trainer.class.php';
require_once 'schedule.class.php';
require_once 'enrollment.class.php';

class ClassModel {
    public string $id;
    public string $name;
    public string $trainer_id;
    public int $duration;
    public int $capacity;
    public string $descriptionShort;
    public string $descriptionLong;
    public string $difficulty;
    
    public array $categories = [];
    public array $schedules = [];
    public array $enrolled = [];
    
    public ?ClassInstance $nextSlot = null;

    public function __construct(
        string $id, string $name, Trainer $trainer,
        int $duration, int $capacity, string $descriptionShort,
        string $descriptionLong, string $difficulty
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->trainer = $trainer;
        $this->duration = $duration;
        $this->capacity = $capacity;
        $this->descriptionShort = $descriptionShort;
        $this->descriptionLong = $descriptionLong;
        $this->difficulty = $difficulty;
    }

    private static function fromRow(array $row, Trainer $trainer): self {
        return new self(
            $row['id'],
            $row['name'],
            $trainer,
            (int) $row['duration'],
            (int) $row['capacity'],
            $row['summary'],
            $row['description'] ?? '',
            $row['difficulty']
        );
    }

    static function getAll(PDO $db, array $filters = []): array {
        [$conditions, $params] = self::buildFilters($filters);

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $sql = 'SELECT classes.*,
                    users.id AS t_id, users.username AS t_username, users.name AS t_name,
                    users.birthday AS t_birthday, users.email AS t_email,
                    users.phone AS t_phone, users.password AS t_password,
                    users.is_admin AS t_adm, trainers.bio AS t_bio
                FROM classes
                JOIN trainers ON trainers.user_id = classes.trainer_id
                JOIN users ON users.id = trainers.user_id' . $where;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $classes = [];
        while ($row = $stmt->fetch()) {
            $trainer = new Trainer(
                $row['t_id'], $row['t_username'], $row['t_name'], $row['t_birthday'],
                $row['t_email'], $row['t_phone'], $row['t_password'], (int) $row['t_adm'],
                $row['t_bio']
            );
            $classes[] = self::fromRow($row, $trainer);
        }

        $classIds = array_map(fn($c) => $c->id, $classes);
        $nextSlots = ClassSchedule::getNextBatch($db, $classIds);
        foreach ($classes as $class) {
            $class->nextSlot = $nextSlots[$class->id] ?? null;
        }
        return $classes;
    }

    private static function buildFilters(array $filters): array {
        $conditions = [];
        $params = [];

        $category = $filters['category'] ?? 'all';
        if ($category !== 'all') {
            $conditions[] = 'EXISTS (SELECT 1 FROM class_categories cc WHERE cc.class_id = classes.id AND cc.category_name = ?)';
            $params[] = $category;
        }

        $trainer = $filters['trainer'] ?? 'all';
        if ($trainer !== 'all') {
            $conditions[] = 'classes.trainer_id = ?';
            $params[] = $trainer;
        }

        $day  = $filters['day']  ?? 'all';
        $time = $filters['time'] ?? 'all';
        if ($day !== 'all' || $time !== 'all') {
            [$scheduleCondition, $scheduleParams] = self::buildScheduleFilter($day, $time);
            $conditions[] = $scheduleCondition;
            $params = array_merge($params, $scheduleParams);
        }

        return [$conditions, $params];
    }

    private static function buildScheduleFilter(string $day, string $time): array {
        $timeRanges = [
            'morning'   => ['06:00', '12:00'],
            'afternoon' => ['12:00', '18:00'],
            'evening'   => ['18:00', '22:00'],
        ];

        $inner = ['cs.class_id = classes.id'];
        $params = [];

        if ($day !== 'all') {
            $inner[] = 'cs.weekday = ?';
            $params[] = $day;
        }

        if ($time !== 'all') {
            [$from, $to] = $timeRanges[$time];
            $inner[] = 'cs.start_time >= ?';
            $inner[] = 'cs.start_time < ?';
            $params[] = $from;
            $params[] = $to;
        }

        $today = date('Y-m-d');
        $now   = date('H:i');
        $inner[] = '(ci.instance_date > ? OR (ci.instance_date = ? AND cs.start_time > ?))';
        $params[] = $today;
        $params[] = $today;
        $params[] = $now;

        $condition = 'EXISTS (SELECT 1 FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              WHERE ' . implode(' AND ', $inner) . ')';

        return [$condition, $params];
    }

    static function getById(PDO $db, string $id, ?string $userId = null): ?self {
        $stmt = $db->prepare('SELECT * FROM classes WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $class = self::fromRow($row, Trainer::getByClassId($db, $id));
        $class->categories = Category::getByClass($db, $id);
        $class->schedules = ClassSchedule::getByClass($db, $id);
        $class->enrolled = $userId ? Enrollment::getUserInstanceIds($db, $userId) : [];
        return $class;
    }

    static function getByTrainer(PDO $db, string $trainerId): array {
        $trainer = Trainer::getByUserId($db, $trainerId);
        if (!$trainer) return [];

        $stmt = $db->prepare('SELECT * FROM classes WHERE trainer_id = ?');
        $stmt->execute([$trainerId]);
        $classes = [];
        while ($row = $stmt->fetch()) {
            $classes[] = self::fromRow($row, $trainer);
        }

        $classIds = array_map(fn($c) => $c->id, $classes);
        $nextSlots = ClassSchedule::getNextBatch($db, $classIds);
        foreach ($classes as $class) {
            $class->nextSlot = $nextSlots[$class->id] ?? null;
        }
        return $classes;
    }
}
?>
