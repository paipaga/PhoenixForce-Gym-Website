<?php
    function getCategories($db) {
        $stmt = $db->prepare('SELECT * FROM categories');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function getTrainers($db) {
        $stmt = $db->prepare('SELECT * FROM trainers JOIN users USING (username)');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function getAllClasses($db) {
        $stmt = $db->prepare('SELECT classes.name AS class_name, classes.image, classes.duration, 
                                classes.capacity, classes.description_short, classes.difficulty,
                                classes.trainer, users.name AS trainer_name
                              FROM classes 
                              JOIN users ON users.username = classes.trainer');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    function getClassByName($db, $name) {
        $stmt = $db->prepare('SELECT classes.name AS class_name, classes.image, classes.duration,
                                classes.capacity, classes.description_short, classes.description_long,
                                classes.difficulty, classes.trainer, users.name AS trainer_name, 
                                trainers.bio
                              FROM classes
                              JOIN users ON users.username = classes.trainer
                              JOIN trainers ON trainers.username = classes.trainer
                              WHERE classes.name = ?');
        $stmt->execute([$name]);
        return $stmt->fetch();
    }

    function getClassSchedule($db, $name) {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, cs.day, cs.start_time, 
                                ci.spots_left, ci.instance_date
                            FROM class_schedule cs
                            JOIN class_instances ci ON ci.schedule_id = cs.id
                            WHERE cs.class_name = :name
                                AND (ci.instance_date > :today
                                    OR (ci.instance_date = :today AND cs.start_time > :now))
                            ORDER BY ci.instance_date ASC, cs.start_time ASC');
        $stmt->execute([':name' => $name, ':today' => $today, ':now' => $now]);
        return $stmt->fetchAll();
    }

    function getNextInstance($db, $name) {
        $today = date('Y-m-d');
        $now = date('H:i');

        $stmt = $db->prepare('SELECT ci.id AS instance_id, cs.day, cs.start_time, 
                                ci.spots_left, ci.instance_date
                              FROM class_schedule cs
                              JOIN class_instances ci ON ci.schedule_id = cs.id
                              WHERE cs.class_name = :name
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
?>