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

    private ?Trainer $trainer = null;
    private ?array $categories = null;
    private ?array $schedules = null;
    private ?array $enrolled = null;

    public function __construct(
        string $id, string $name, string $trainer_id,
        int $duration, int $capacity, string $descriptionShort,
        string $descriptionLong, string $difficulty
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->trainer_id = $trainer_id;
        $this->duration = $duration;
        $this->capacity = $capacity;
        $this->descriptionShort = $descriptionShort;
        $this->descriptionLong = $descriptionLong;
        $this->difficulty = $difficulty;
    }

    public function getTrainer(PDO $db): Trainer {
        if ($this->trainer === null) {
            $this->trainer = Trainer::getByUserId($db, $this->trainer_id);
        }
        return $this->trainer;
    }

    public function getCategories(PDO $db): array {
        if ($this->categories === null) {
            $this->categories = Category::getByClass($db, $this->id);
        }
        return $this->categories;
    }

    public function getSchedules(PDO $db): array {
        if ($this->schedules === null) {
            $this->schedules = ClassSchedule::getByClass($db, $this->id);
        }
        return $this->schedules;
    }

    public function getEnrolled(PDO $db, string $userId): array {
        if ($this->enrolled === null) {
            $this->enrolled = Enrollment::getUserInstanceIds($db, $userId);
        }
        return $this->enrolled;
    }

    private static function fromRow(array $row, ?Trainer $trainer = null): self {
        $class = new self(
            $row['id'],
            $row['name'],
            $row['trainer_id'],
            (int) $row['duration'],
            (int) $row['capacity'],
            $row['summary'],
            $row['description'] ?? '',
            $row['difficulty']
        );
        $class->trainer = $trainer;
        return $class;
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
                JOIN users ON users.id = trainers.user_id' . $where . ' ORDER BY classes.name';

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

        $day = $filters['day'] ?? 'all';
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
            'morning' => ['06:00', '12:00'],
            'afternoon' => ['12:00', '18:00'],
            'evening' => ['18:00', '22:00'],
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

        $condition = 'EXISTS (SELECT 1 FROM class_schedule cs WHERE ' . implode(' AND ', $inner) . ')';

        return [$condition, $params];
    }

    static function getByInstanceId(PDO $db, int $instanceId): ?self {
        $stmt = $db->prepare('SELECT class_id FROM class_instances WHERE id = ?');
        $stmt->execute([$instanceId]);
        $row = $stmt->fetch();
        return $row ? self::getById($db, $row['class_id']) : null;
    }

    static function getById(PDO $db, string $id): ?self {
        $stmt = $db->prepare('SELECT * FROM classes WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return self::fromRow($row);
    }

    static function delete(PDO $db, string $id): void {
        $db->prepare('DELETE FROM classes WHERE id = ?')->execute([$id]);
    }

    static function update(PDO $db, string $id, array $data): void {
        $stmt = $db->prepare('UPDATE classes SET name = ?, trainer_id = ?, duration = ?, capacity = ?, summary = ?, description = ?, difficulty = ? WHERE id = ?');
        $stmt->execute([$data['name'], $data['trainer_id'], (int) $data['duration'],
                        (int) $data['capacity'], $data['summary'], $data['description'],
                        $data['difficulty'], $id]);
    }

    static function add(PDO $db, array $data): string {
        $id = generateUUID();
        $stmt = $db->prepare('INSERT INTO classes (id, name, trainer_id, duration, capacity, summary, description, difficulty)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$id, $data['name'], $data['trainer_id'], (int) $data['duration'],
                        (int) $data['capacity'], $data['summary'], $data['description'], $data['difficulty']]);
        return $id;
    }

    static function isUserEnrolledInFuture(PDO $db, string $userId, string $classId): bool {
        $today = date('Y-m-d');
        $now = date('H:i');
        $stmt = $db->prepare(
            'SELECT 1 FROM enrollments e
                JOIN class_instances ci ON e.instance_id = ci.id
                WHERE ci.class_id = ? AND e.user_id = ?
                    AND (ci.instance_date > ?
                    OR (ci.instance_date = ? AND ci.start_time > ?))'
        );
        $stmt->execute([$classId, $userId, $today, $today, $now]);
        return $stmt->fetchColumn() !== false;
    }

    static function getByTrainer(PDO $db, string $trainerId): array {
        $trainer = Trainer::getByUserId($db, $trainerId);
        if (!$trainer) return [];

        $stmt = $db->prepare('SELECT * FROM classes WHERE trainer_id = ? ORDER BY name');
        $stmt->execute([$trainerId]);
        $classes = [];
        while ($row = $stmt->fetch()) {
            $classes[] = self::fromRow($row, $trainer);
        }

        return $classes;
    }
}
?>
