<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../template/profile.php');

    if (!isset($_SESSION['user_id']) || !isset($_GET['user_id'])) {
        http_response_code(401);
        exit;
    }

    $db = getDatabaseConnection();

    $user = Trainer::getByUserId($db, $_GET['user_id']) ?? User::getById($db, $_GET['user_id']);
    if (!$user) {
        http_response_code(404);
        exit;
    }

    $isOwner   = $_SESSION['user_id'] === $user->id;
    $isAdmin   = $_SESSION['is_admin'];
    $isTrainer = Trainer::getByUserId($db, $_SESSION['user_id']) !== null;

    if (!$isOwner && !$isAdmin && !$isTrainer && !($user instanceof Trainer)) {
        http_response_code(403);
        exit;
    }

    $classes    = $user instanceof Trainer ? ClassModel::getByTrainer($db, $user->id) : [];
    $categories = Category::getAll($db);

    require_once('../utils/images.php');
    output_profile($user, $classes, $isOwner, $isAdmin, $categories, $db);
?>
