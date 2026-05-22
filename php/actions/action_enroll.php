<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../../database/queries/enrollment.class.php');
    require_once('../../database/queries/trainer.class.php');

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

        $trainer = Trainer::getByInstanceId($db, $instanceId);
        if ($trainer && $trainer->id === $targetUserId) {
            echo json_encode(['success' => false, 'error' => 'trainer_own_class']);
            exit;
        }

        $enrolled = Enrollment::enroll($db, $targetUserId, $instanceId);

        if (!$enrolled) {
            echo json_encode(['success' => false, 'error' => 'class_full']);
            exit;
        }

        $spots = ClassInstance::getSpotsLeft($db, $instanceId);
        echo json_encode(['success' => true, 'available_spots' => $spots]);
    } catch (PDOException $e) {
        $error = str_contains($e->getMessage(), 'enrollments') ? 'already_enrolled' : 'db_error';
        echo json_encode(['success' => false, 'error' => $error]);
    }
    exit;
?>
