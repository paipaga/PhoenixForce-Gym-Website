<?php
    function generateUUID() {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    function addUser($db, $data) {
        $id = generateUUID();
        $stmt = $db->prepare('INSERT INTO users
            (id, username, name, birthday, email, phone, password)
            VALUES (?, ?, ?, ?, ?, ?, ?)');

        $stmt->execute([
            $id,
            $data['username'],
            $data['name'],
            $data['birthday'],
            $data['email'],
            $data['phone'],
            sha1($data['password'])
        ]);

        return $id;
    }

    function getUserById($db, $id) {
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    function getUserByLogin($db, $username) {
        $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    function updateUser($db, $id, $data) {
        $stmt = $db->prepare('UPDATE users SET username = ?, name = ?, email = ?, phone = ?, birthday = ? WHERE id = ?');
        $stmt->execute([$data['username'], $data['name'], $data['email'], $data['phone'], $data['birthday'], $id]);
    }

    function updatePassword($db, $id, $password) {
        $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([sha1($password), $id]);
    }

    function isTrainer($db, $user_id) {
        $stmt = $db->prepare('SELECT * FROM trainers WHERE user_id = ?');
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    }

    function getTrainerSpecializations($db, $user_id) {
        $stmt = $db->prepare('SELECT category_name FROM trainer_specializations WHERE user_id = ?');
        $stmt->execute([$user_id]);
        return array_column($stmt->fetchAll(), 'category_name');
    }

    function updateTrainerBio($db, $user_id, $bio) {
        $stmt = $db->prepare('UPDATE trainers SET bio = ? WHERE user_id = ?');
        $stmt->execute([$bio, $user_id]);
    }

    function updateTrainerSpecializations($db, $user_id, $specializations) {
        $stmt = $db->prepare('DELETE FROM trainer_specializations WHERE user_id = ?');
        $stmt->execute([$user_id]);

        $stmt = $db->prepare('INSERT INTO trainer_specializations (user_id, category_name) VALUES (?, ?)');
        foreach ($specializations as $spec) {
            $stmt->execute([$user_id, $spec]);
        }
    }

    function getEnrolledInstances($db, $user_id) {
        $stmt = $db->prepare('SELECT instance_id FROM enrollments WHERE user_id = ?');
        $stmt->execute([$user_id]);
        return array_column($stmt->fetchAll(), 'instance_id');
    }

    function enrollUser($db, $user_id, $instance_id) {
        $stmt = $db->prepare('INSERT INTO enrollments (user_id, instance_id, enrolled_at) VALUES (?, ?, ?)');
        $stmt->execute([$user_id, $instance_id, date('Y-m-d H:i:s')]);
    }

    function unenrollUser($db, $user_id, $instance_id) {
        $stmt = $db->prepare('DELETE FROM enrollments WHERE user_id = ? AND instance_id = ?');
        $stmt->execute([$user_id, $instance_id]);
    }
?>