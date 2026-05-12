<?php
    session_start();
    require_once('../../database/connection.php');
    require_once('../../database/queries/users.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
        header('Location: ../profile.php');
        exit;
    }

    $db = getDatabaseConnection();
    $user_id = $_SESSION['user_id'];

    if (isset($_FILES['profilepic']) && $_FILES['profilepic']['error'] === 0) {
        $tempFile = $_FILES['profilepic']['tmp_name'];
        $img = @imagecreatefromjpeg($tempFile)
            ?: @imagecreatefrompng($tempFile)
            ?: @imagecreatefromgif($tempFile);

        if ($img) {
            $basePath = '../../database/images/avatars/';
            imagejpeg($img, $basePath . 'user' . $user_id . '.jpg');
        }
    }

    try {
        updateUser($db, $user_id, $_POST);
    } catch (PDOException $e) {
        header('Location: ../profile.php?error=username_taken');
        exit;
    }

    if (!empty($_POST['password'])) {
        updatePassword($db, $user_id, $_POST['password']);
    }

    if (isTrainer($db, $user_id)) {
        updateTrainerBio($db, $user_id, $_POST['bio'] ?? '');
        updateTrainerSpecializations($db, $user_id, $_POST['specializations'] ?? []);
    }

    header('Location: ../profile.php?user_id=' . $user_id);
    exit;
?>