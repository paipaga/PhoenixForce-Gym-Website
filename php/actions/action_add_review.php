<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/review.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'method_not_allowed']); exit;
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']); exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']); exit;
    }

    $classId = trim($_POST['class_id'] ?? '');
    $rating  = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if (!$classId || $rating < 1 || $rating > 5 || $comment === '') {
        echo json_encode(['success' => false, 'error' => 'invalid_input']); exit;
    }

    $db = getDatabaseConnection();
    Review::add($db, $classId, $_SESSION['user_id'], $rating, $comment);

    echo json_encode(['success' => true]);
    exit;
?>
