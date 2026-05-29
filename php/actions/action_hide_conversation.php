<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/message.class.php');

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

    $userId    = $_SESSION['user_id'];
    $partnerId = trim($_POST['partner_id'] ?? '');

    if (!$partnerId || $partnerId === $userId) {
        echo json_encode(['success' => false, 'error' => 'invalid_input']);
        exit;
    }

    $db = getDatabaseConnection();
    Message::hideConversation($db, $userId, $partnerId);

    echo json_encode(['success' => true]);
    exit;
?>
