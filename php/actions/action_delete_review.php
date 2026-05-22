<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/review.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../pages/classes.php');
        exit;
    }

    if (!isset($_SESSION['user_id']) || !($_SESSION['is_admin'] ?? false)) {
        header('Location: ../pages/login.php');
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        header('Location: ../pages/classes.php');
        exit;
    }

    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $classId  = trim($_POST['class_id'] ?? '');

    if ($reviewId) {
        $db = getDatabaseConnection();
        Review::delete($db, $reviewId);
    }

    header('Location: ../pages/class.php?class_id=' . urlencode($classId));
    exit;
?>
