<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../../database/queries/enrollment.class.php');
    require_once('../../database/queries/trainer.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Invalid method']);
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }

    try {
        $db = getDatabaseConnection();

        $trainer = Trainer::getByInstanceId($db, (int) $_POST['instance_id']);
        if ($trainer && $trainer->id === $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'error' => 'Trainers cannot enroll in their own classes']);
            exit;
        }

        $enrolled = Enrollment::enroll($db, $_SESSION['user_id'], (int) $_POST['instance_id']);
        
        if (!$enrolled) {
            echo json_encode(['success' => false, 'error' => 'Class is full or already enrolled']);
            exit;
        }

        $spots = ClassInstance::getSpotsLeft($db, (int) $_POST['instance_id']);
        echo json_encode(['success' => true, 'available_spots' => $spots]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
    exit;
?>
