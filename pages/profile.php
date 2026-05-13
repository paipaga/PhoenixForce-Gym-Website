<?php
    require_once('../database/connection.php');
    require_once('../database/queries/user.class.php');
    require_once('../database/queries/trainer.class.php');
    require_once('../database/queries/category.class.php');
    require_once('../database/queries/class.class.php');
    require_once('template/common.php');
    require_once('template/profile.php');

    $db = getDatabaseConnection();

    if (isset($_GET['user_id'])) {
        if (!isset($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
        $user = User::getById($db, $_GET['user_id']);
        $isOwner = isset($_SESSION['user_id']) && $_SESSION['user_id'] === $_GET['user_id'];
    }

    if (!$user) {
        header('Location: classes.php');
        exit;
    }

    $trainer = Trainer::getByUserId($db, $user->id);
    $specializations = $trainer ? Trainer::getSpecializations($db, $user->id) : [];
    $categories = Category::getAll($db);
    $classes = $trainer ? ClassModel::getByTrainer($db, $user->id) : [];

    start_html($user->name, 'profile');
    output_profile($user, $trainer, $specializations, $categories, $classes, $isOwner);
    end_html();
?>
