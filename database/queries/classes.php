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
        $days = ['monday' => 0, 'tuesday' => 1, 'wednesday' => 2, 'thursday' => 3,
                 'friday' => 4, 'saturday' => 5, 'sunday' => 6];

        $current_day = strtolower(date('l'));
        $current_time = date('H:i');
        $current_day_num = $days[$current_day];

        $stmt = $db->prepare('SELECT id, day, start_time, spots_left,
                            CASE WHEN day = :day AND start_time <= :time THEN 1 ELSE 0 END AS past
                            FROM class_schedule
                            WHERE class_name = :name
                            ORDER BY
                                past ASC,
                                (CASE day
                                WHEN "monday" THEN 0 WHEN "tuesday" THEN 1 WHEN "wednesday" THEN 2
                                WHEN "thursday" THEN 3 WHEN "friday" THEN 4 WHEN "saturday" THEN 5
                                WHEN "sunday" THEN 6
                                END - :day_num + 7) % 7 ASC,
                                start_time ASC');
        
        $stmt->execute([':name' => $name, ':day_num' => $current_day_num, 
                        ':day' => $current_day, ':time' => $current_time]);
        return $stmt->fetchAll();
    }

    function getNextClass($db, $name) {
        $days = ['monday' => 0, 'tuesday' => 1, 'wednesday' => 2, 'thursday' => 3,
                'friday' => 4, 'saturday' => 5, 'sunday' => 6];

        $current_day = strtolower(date('l'));
        $current_time = date('H:i');
        $current_day_num = $days[$current_day];

        $stmt = $db->prepare('SELECT id, day, start_time, spots_left FROM class_schedule
                            WHERE class_name = :name
                                AND NOT (day = :day AND start_time <= :time)
                            ORDER BY
                                (CASE day
                                WHEN "monday" THEN 0 WHEN "tuesday" THEN 1 WHEN "wednesday" THEN 2
                                WHEN "thursday" THEN 3 WHEN "friday" THEN 4 WHEN "saturday" THEN 5
                                WHEN "sunday" THEN 6 END - :day_num + 7) % 7 ASC,
                                start_time ASC
                            LIMIT 1');

        $stmt->execute([':name' => $name, ':day' => $current_day, 
                        ':time' => $current_time, ':day_num' => $current_day_num]);
        return $stmt->fetch();
    }

    function getEnrolledSlots($db, $username) {
        $stmt = $db->prepare('SELECT schedule_id FROM enrollments WHERE username = ?');
        $stmt->execute([$username]);
        return array_column($stmt->fetchAll(), 'schedule_id');
    }
?>