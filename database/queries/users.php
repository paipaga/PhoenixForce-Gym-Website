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

    function getEnrolledInstances($db, $username) {
        $stmt = $db->prepare('SELECT instance_id FROM enrollments WHERE username = ?');
        $stmt->execute([$username]);
        return array_column($stmt->fetchAll(), 'instance_id');
    }

    function enrollUser($db, $username, $instance_id) {
        $stmt = $db->prepare('INSERT INTO enrollments (username, instance_id, enrolled_at) 
                              VALUES (?, ?, ?)');
        $stmt->execute([$username, $instance_id, date('Y-m-d H:i:s')]);
    }

    function unenrollUser($db, $username, $instance_id) {
        $stmt = $db->prepare('DELETE FROM enrollments WHERE username = ? AND instance_id = ?');
        $stmt->execute([$username, $instance_id]);
    }
?>