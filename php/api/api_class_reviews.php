<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/review.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../template/class.php');

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401); exit;
    }

    $classId = trim($_GET['class_id'] ?? '');
    if (!$classId) { 
        http_response_code(400); 
        exit; 
    }

    $db = getDatabaseConnection();
    $uid = $_SESSION['user_id'];
    $isAdmin = $_SESSION['is_admin'] ?? false;

    $class = ClassModel::getById($db, $classId);
    if (!$class) { 
        http_response_code(404); 
        exit; 
    }

    $isOwnTrainer = !$isAdmin && $class->trainer_id === $uid;
    $reviews = Review::getByClass($db, $classId);
    $userReview = (!$isAdmin && !$isOwnTrainer) ? Review::getUserReview($db, $classId, $uid) : null;
    $canReview = !$isAdmin && !$isOwnTrainer && !$userReview;

    output_class_reviews($class, $reviews, $userReview, $canReview, $isAdmin);
?>
