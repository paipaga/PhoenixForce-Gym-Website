<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/equipment.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'method_not_allowed', 'message' => 'Something went wrong. Please try again.']);
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You do not have permission to do this.']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf', 'message' => 'Session expired. Please refresh the page and try again.']);
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'not_found', 'message' => 'The item could not be found.']); exit;
    }

    try {
        $db = getDatabaseConnection();
        Equipment::delete($db, $id);

        foreach (['jpg', 'png', 'avif'] as $ext) {
            $imgPath = __DIR__ . '/../../database/images/equipment/' . $id . '.' . $ext;
            if (file_exists($imgPath)) unlink($imgPath);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'db_error', 'message' => 'A database error occurred. Please try again.']);
        exit;
    }

    echo json_encode(['success' => true]);
    exit;
?>
