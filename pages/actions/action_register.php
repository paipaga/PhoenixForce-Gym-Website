<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']);
        exit;
    }

    if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
        echo json_encode(['success' => false, 'error' => 'invalid_username']);
        exit;
    }

    if (str_contains($_POST['password'] ?? '', ' ')) {
        echo json_encode(['success' => false, 'error' => 'invalid_password']);
        exit;
    }

    $db = getDatabaseConnection();

    try {
        $isTrainer = isset($_POST['isTrainer']) && $_SESSION['is_admin'];
        $user = User::add($db, $_POST);

        if ($isTrainer) {
            $db->prepare('INSERT INTO trainers (user_id, bio) VALUES (?, ?)')->execute([$user->id, '']);
        }

        if (isset($_FILES['profilepic']) && $_FILES['profilepic']['error'] === 0) {
            $tempFile = $_FILES['profilepic']['tmp_name'];
            $img = @imagecreatefromjpeg($tempFile)
                ?: @imagecreatefrompng($tempFile)
                ?: @imagecreatefromgif($tempFile);

            if ($img) {
                $basePath = '../../database/images/users/';
                if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                imagejpeg($img, $basePath . $user->id . '.jpg');
            }
        }

        if (!isset($_SESSION['user_id'])) {
            $_SESSION['user_id'] = $user->id;
            echo json_encode(['success' => true, 'redirect' => 'classes.php']);
        } else {
            echo json_encode(['success' => true, 'redirect' => 'members.php']);
        }
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'already_exists']);
        exit;
    }
?>
