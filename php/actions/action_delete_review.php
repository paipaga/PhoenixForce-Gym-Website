<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/review.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'method_not_allowed']); exit;
    }

    if (!isset($_SESSION['user_id']) || !($_SESSION['is_admin'] ?? false)) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']); exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']); exit;
    }

    $reviewId = (int) ($_POST['review_id'] ?? 0);

    if (!$reviewId) {
        echo json_encode(['success' => false, 'error' => 'invalid_input']); exit;
    }

    $db = getDatabaseConnection();
    Review::delete($db, $reviewId);

    echo json_encode(['success' => true]);
    exit;
?>
