<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../../database/queries/enrollment.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']);
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']);
        exit;
    }

    try {
        $db = getDatabaseConnection();
        $instanceId = (int) $_POST['instance_id'];

        $isAdmin = $_SESSION['is_admin'] ?? false;
        $targetUserId = ($isAdmin && !empty($_POST['user_id']))
            ? $_POST['user_id']
            : $_SESSION['user_id'];

        Enrollment::unenroll($db, $targetUserId, $instanceId);

        $spots = ClassInstance::getSpotsLeft($db, $instanceId);
        echo json_encode(['success' => true, 'available_spots' => $spots]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'db_error']);
    }
    exit;
?>
