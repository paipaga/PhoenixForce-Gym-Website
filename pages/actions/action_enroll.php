<?php
    session_start();
    require_once('../../database/connection.php');
    require_once('../../database/queries/users.php');
    require_once('../../database/queries/classes.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Invalid method']);
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }

    $db = getDatabaseConnection();

    try {
        enrollUser($db, $_SESSION['user_id'], $_POST['instance_id']);
        $spots = getSpotsLeft($db, $_POST['instance_id']);
        echo json_encode(['success' => true, 'spots_left' => $spots]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Already enrolled']);
    }
    exit;
?>