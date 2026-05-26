<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/equipment.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'method_not_allowed']);
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']);
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'not_found']); exit;
    }

    try {
        $db = getDatabaseConnection();
        Equipment::delete($db, $id);

        foreach (['jpg', 'png', 'avif'] as $ext) {
            $imgPath = __DIR__ . '/../../database/images/equipment/' . $id . '.' . $ext;
            if (file_exists($imgPath)) unlink($imgPath);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'db_error']);
        exit;
    }

    echo json_encode(['success' => true]);
    exit;
?>
