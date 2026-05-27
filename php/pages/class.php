<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/review.class.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../template/common.tpl.php');
    require_once('../template/class.tpl.php');

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $db = getDatabaseConnection();
    ClassInstance::generateForAll($db);

    $class = ClassModel::getById($db, $_GET['class_id'] ?? '');

    if (!$class) {
        header('Location: main.php');
        exit;
    }

    $userId = $_SESSION['user_id'] ?? null;
    $isAdmin = $_SESSION['is_admin'] ?? false;
    $isOwnTrainer = !$isAdmin && $userId && $class->trainer_id === $userId;

    $reviews = Review::getByClass($db, $class->id);
    $userReview = ($userId && !$isAdmin && !$isOwnTrainer) ? Review::getUserReview($db, $class->id, $userId) : null;

    $pastInstances = ClassInstance::getPastByClass($db, $class->id);
    $canReview = $userId && !$isAdmin && !$isOwnTrainer && !$userReview;

    $canSeeAttendees = $isAdmin || $isOwnTrainer;

    start_html($class->name, 'classes');
    output_class($class, $userId, $isAdmin, $isOwnTrainer, $db, $reviews, $userReview, $canReview, $pastInstances, $canSeeAttendees);
    end_html();
?>
