<?php
    function addUser($db, $data) {
        $stmt = $db->prepare('INSERT INTO users 
            (username, name, birthday, email, phone, password) 
            VALUES (?, ?, ?, ?, ?, ?)');

        $stmt->execute([
            $data['username'],
            $data['name'],
            $data['birthday'],
            $data['email'],
            $data['phone'],
            sha1($data['password'])
        ]);
    }

    function getUserByUsername($db, $username) {
        $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    function enrollUser($db, $username, $schedule_id) {
        $stmt = $db->prepare('INSERT INTO enrollments (username, schedule_id, enrolled_at) VALUES (?, ?, ?)');
        $stmt->execute([$username, $schedule_id, date('Y-m-d H:i:s')]);
    }
?>