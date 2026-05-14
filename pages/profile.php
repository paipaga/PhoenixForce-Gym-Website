<?php
    require_once('../database/connection.php');
    require_once('../database/queries/trainer.class.php');
    require_once('../database/queries/class.class.php');
    require_once('../database/queries/category.class.php');
    require_once('template/common.php');
    require_once('template/profile.php');

    $db = getDatabaseConnection();

    if (!isset($_GET['user_id']) || !isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $user = Trainer::getByUserId($db, $_GET['user_id']) ?? User::getById($db, $_GET['user_id']);
    if (!$user) {
        header('Location: classes.php');
        exit;
    }
    
    $isAdmin = $_SESSION['is_admin'] == 1;
    $isOwner = $_SESSION['user_id'] === $_GET['user_id'];
    $classes = $user instanceof Trainer ? ClassModel::getByTrainer($db, $user->id) : [];
    $categories = Category::getAll($db);

    start_html($user->name, 'profile');
    output_profile($user, $classes, $isOwner, $isAdmin, $categories, $db);
    end_html();
?>
