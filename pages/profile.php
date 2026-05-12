<?php
    require_once('../database/connection.php');
    require_once('../database/queries/users.php');
    require_once('../database/queries/classes.php');
    require_once('template/common.php');
    require_once('template/profile.php');

    $db = getDatabaseConnection();

    if (isset($_GET['user_id'])) {
        if (!isset($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
        $user = getUserById($db, $_GET['user_id']);
        $isOwner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $_GET['user_id'];
    }

    if (!$user) {
        header('Location: classes.php');
        exit;
    }

    $trainer = isTrainer($db, $user['id']);
    $specializations = $trainer ? getTrainerSpecializations($db, $user['id']) : [];
    $categories = getCategories($db);
    $classes = $trainer ? getClassesByTrainer($db, $user['id']) : [];

    start_html($user['name'], 'profile');
    output_profile($user, $trainer, $specializations, $categories, $classes, $isOwner);
    end_html();
?>