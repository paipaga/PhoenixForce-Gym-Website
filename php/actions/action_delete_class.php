<?php
    header('Content-Type: application/json');
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']); exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']); exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']); exit;
    }

    $classId = $_POST['class_id'] ?? '';
    if (!$classId) {
        echo json_encode(['success' => false, 'error' => 'not_found']); exit;
    }

    try {
        $db = getDatabaseConnection();
        ClassModel::delete($db, $classId);

        $classImg = __DIR__ . '/../../database/images/classes/' . $classId . '.jpg';
        if (file_exists($classImg)) unlink($classImg);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'db_error']); exit;
    }

    echo json_encode(['success' => true, 'redirect' => 'classes.php']);
    exit;
?>
