<?php
    function getCategories($db) {
        $stmt = $db->prepare('SELECT * FROM categories');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function getTrainers($db) {
        $stmt = $db->prepare('SELECT trainers.*, users.id, users.username, users.name
                              FROM trainers JOIN users ON users.id = trainers.user_id');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function getAllClasses($db, $filters = []) {
        $category = $filters['category'] ?? 'all';
        $trainer  = $filters['trainer']  ?? 'all';
        $day      = $filters['day']      ?? 'all';
        $time     = $filters['time']     ?? 'all';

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
                    classes.duration, classes.capacity, classes.description_short, classes.difficulty,
                    classes.trainer_id, users.name AS trainer_name, users.username AS trainer_username
                FROM classes
                JOIN users ON users.id = classes.trainer_id
                WHERE ' . implode(' AND ', $where);

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    function getClassById($db, $id) {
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
        return $stmt->fetch();
    }

    function getClassesByTrainer($db, $user_id) {
        $stmt = $db->prepare('SELECT classes.id AS class_id, classes.name AS class_name,
                                classes.image, classes.duration, classes.difficulty,
                                classes.description_short
                              FROM classes WHERE trainer_id = ?');
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }

    function getClassSchedule($db, $class_id) {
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
        $stmt->execute([':class_id' => $class_id, ':today' => $today, ':now' => $now]);
        return $stmt->fetchAll();
    }

    function getNextInstance($db, $name) {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, cs.day, cs.start_time,
                                ci.spots_left, ci.instance_date
                              FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              JOIN classes ON classes.id = cs.class_id
                              WHERE classes.name = :name
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today
                                        AND cs.start_time > :now))
                              ORDER BY ci.instance_date ASC, cs.start_time ASC
                              LIMIT 1');
        $stmt->execute([':name' => $name, ':today' => $today, ':now' => $now]);
        return $stmt->fetch();
    }

    function generateInstances($db) {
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

            $stmt = $db->prepare('INSERT OR IGNORE INTO class_instances (schedule_id, instance_date)
                                VALUES (?, ?)');
            $stmt->execute([$schedule['id'], $date]);
        }
    }

    function getSpotsLeft($db, $instance_id) {
        $stmt = $db->prepare('SELECT spots_left FROM class_instances WHERE id = ?');
        $stmt->execute([$instance_id]);
        $row = $stmt->fetch();
        return $row['spots_left'];
    }
?>
