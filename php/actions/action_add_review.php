<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/review.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../pages/classes.php');
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        header('Location: ../pages/login.php');
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        header('Location: ../pages/classes.php');
        exit;
    }

    $classId = trim($_POST['class_id'] ?? '');
    $rating  = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if (!$classId || $rating < 1 || $rating > 5 || $comment === '') {
        header('Location: ../pages/class.php?class_id=' . urlencode($classId));
        exit;
    }

    $db = getDatabaseConnection();
    Review::add($db, $classId, $_SESSION['user_id'], $rating, $comment);

    header('Location: ../pages/class.php?class_id=' . urlencode($classId));
    exit;
?>
