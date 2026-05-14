<?php
    session_start();
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/trainer.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
        header('Location: ../profile.php');
        exit;
    }

    $db = getDatabaseConnection();
    $user_id = $_POST['user_id'];

    $sessionUser = User::getById($db, $_SESSION['user_id']);
    if (!$sessionUser) {
        session_destroy();
        header('Location: ../login.php');
        exit;
    }

    if (!$sessionUser->isAdmin && $_SESSION['user_id'] !== $user_id) {
        header('Location: ../profile.php?user_id=' . $user_id);
        exit;
    }

    if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
        header('Location: ../profile.php?user_id=' . $user_id);
        exit;
    }

    if (isset($_FILES['profilepic']) && $_FILES['profilepic']['error'] === 0) {
        $tempFile = $_FILES['profilepic']['tmp_name'];
        $img = @imagecreatefromjpeg($tempFile)
            ?: @imagecreatefrompng($tempFile)
            ?: @imagecreatefromgif($tempFile);

        if ($img) {
            $basePath = '../../database/images/users/';
            imagejpeg($img, $basePath . $user_id . '.jpg');
        }
    }

    try {
        User::update($db, $user_id, $_POST);
    } catch (PDOException $e) {
        header('Location: ../profile.php?error=username_taken');
        exit;
    }

    if (!empty($_POST['password'])) {
        User::updatePassword($db, $user_id, $_POST['password']);
    }

    if (Trainer::getByUserId($db, $user_id)) {
        Trainer::updateBio($db, $user_id, $_POST['bio'] ?? '');
        Trainer::updateSpecializations($db, $user_id, $_POST['specializations'] ?? []);
    }

    header('Location: ../profile.php?user_id=' . $user_id);
    exit;
?>
