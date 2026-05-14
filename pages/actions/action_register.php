<?php
    session_start();
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../register.php');
        exit;
    }

    if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
        header('Location: ../register.php?error=invalid_username');
        exit;
    }

    $db = getDatabaseConnection();

    try {
        $user_id = User::add($db, $_POST);

        if (isset($_FILES['profilepic']) && $_FILES['profilepic']['error'] === 0) {
            $tempFile = $_FILES['profilepic']['tmp_name'];
            $img = @imagecreatefromjpeg($tempFile)
                ?: @imagecreatefrompng($tempFile)
                ?: @imagecreatefromgif($tempFile);

            if ($img) {
                $basePath = '../../database/images/users/';
                if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                imagejpeg($img, $basePath . $user_id . '.jpg');
            }
        }

        $_SESSION['user_id'] = $user_id;
        header('Location: ../classes.php');
        exit;
    } catch (PDOException $e) {
        header('Location: ../register.php?error=already_exists');
        exit;
    }
?>
