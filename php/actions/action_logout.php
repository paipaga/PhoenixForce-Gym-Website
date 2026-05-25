<?php
    header('Content-Type: application/json');
    require_once('../../database/connection.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']); exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']); exit;
    }

    session_destroy();

    echo json_encode(['success' => true, 'redirect' => 'main.php']);
    exit;
?>
