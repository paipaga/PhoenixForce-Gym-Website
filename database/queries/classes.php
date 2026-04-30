<?php
    function getCategories($db) {
        $stmt = $db->prepare('SELECT * FROM categories');

        $stmt->execute();
        $categories = $stmt->fetchAll();

        return $categories;
    }

    function getTrainers($db) {
        $stmt = $db->prepare('SELECT * FROM trainers JOIN users USING (username)');
                
        $stmt->execute();
        $trainers = $stmt->fetchAll();
       
        return $trainers;
    }

    function getAllClasses($db) {
        $days = ['monday' => 0, 'tuesday' => 1, 'wednesday' => 2, 'thursday' => 3, 
         'friday' => 4, 'saturday' => 5, 'sunday' => 6];

        $current_day = strtolower(date('l'));
        $current_time = date('H:i');
        $current_day_num = $days[$current_day];
        
        $stmt = $db->prepare('SELECT classes.name AS class_name, classes.trainer, classes.duration, classes.image,
                                classes.capacity, classes.description_short, classes.description_long, 
                                classes.difficulty, users.name AS trainer_name,
                                class_schedule.spots_left, class_schedule.day, class_schedule.start_time
                            FROM classes
                            JOIN users ON users.username = classes.trainer
                            JOIN class_schedule ON class_schedule.class_name = classes.name
                            WHERE class_schedule.id = (SELECT id FROM class_schedule cs2
                            WHERE cs2.class_name = classes.name
                                AND NOT (cs2.day = :day AND cs2.start_time <= :time)
                            ORDER BY
                                (CASE cs2.day
                                WHEN "monday" THEN 0 WHEN "tuesday" THEN 1 WHEN "wednesday" THEN 2
                                WHEN "thursday" THEN 3 WHEN "friday" THEN 4 WHEN "saturday" THEN 5
                                WHEN "sunday" THEN 6 END - :day_num + 7) % 7 ASC,
                            cs2.start_time ASC
                            LIMIT 1)
                            GROUP BY classes.name');

        $stmt->execute([':day' => $current_day, ':time' => $current_time, ':day_num' => $current_day_num]);
        $classes = $stmt->fetchAll();

        return $classes;
    }

    function getClassByName($db, $name) {
        $stmt = $db->prepare('SELECT classes.name AS class_name, classes.trainer, classes.duration,
                                classes.capacity, classes.description_short, classes.description_long,
                                classes.difficulty, classes.image, users.name AS trainer_name,
                                trainers.bio
                            FROM classes
                            JOIN users ON users.username = classes.trainer
                            JOIN trainers ON trainers.username = classes.trainer
                            WHERE classes.name = ?');
        $stmt->execute([$name]);
        $class = $stmt->fetch();
        
        $days = ['monday' => 0, 'tuesday' => 1, 'wednesday' => 2, 'thursday' => 3,
         'friday' => 4, 'saturday' => 5, 'sunday' => 6];

        $current_day = strtolower(date('l'));
        $current_time = date('H:i');
        $current_day_num = $days[$current_day];

        $stmt2 = $db->prepare('SELECT id, day, start_time, spots_left,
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
        
        $stmt2->execute([':name' => $name, ':day_num' => $current_day_num, ':day' => $current_day, ':time' => $current_time]);
        $class['schedule'] = $stmt2->fetchAll();

        return $class;
    }
?>