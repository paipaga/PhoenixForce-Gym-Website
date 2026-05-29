<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../../database/queries/enrollment.class.php');
    require_once('../../database/queries/trainer.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method', 'message' => 'Something went wrong. Please try again.']);
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You must be logged in to do this.']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf', 'message' => 'Session expired. Please refresh the page and try again.']);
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
            $msg = $isAdmin ? 'This user is the trainer for this class.' : 'You cannot enroll in a class you train.';
            echo json_encode(['success' => false, 'error' => 'trainer_own_class', 'message' => $msg]);
            exit;
        }

        $enrolled = Enrollment::enroll($db, $targetUserId, $instanceId);

        if (!$enrolled) {
            $msg = $isAdmin ? 'This slot is full — no spots remaining.' : 'This class is full.';
            echo json_encode(['success' => false, 'error' => 'class_full', 'message' => $msg]);
            exit;
        }

        $spots = ClassInstance::getSpotsLeft($db, $instanceId);
        echo json_encode(['success' => true, 'available_spots' => $spots]);
    } catch (PDOException $e) {
        $isAlready = str_contains($e->getMessage(), 'enrollments');
        $msg = $isAlready
            ? ($isAdmin ?? false ? 'This user is already enrolled in this slot.' : 'You are already enrolled in this class.')
            : 'Something went wrong. Please try again.';
        echo json_encode(['success' => false, 'error' => $isAlready ? 'already_enrolled' : 'db_error', 'message' => $msg]);
    }
    exit;
?>
