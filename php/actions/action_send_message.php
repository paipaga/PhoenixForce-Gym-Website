<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/message.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method', 'message' => 'Something went wrong. Please try again.']);
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You are not allowed to send messages here.']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf', 'message' => 'Session expired. Please refresh the page.']);
        exit;
    }

    $senderId = $_SESSION['user_id'];
    $receiverId = trim($_POST['receiver_id'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (!$receiverId || !$content) {
        echo json_encode(['success' => false, 'error' => 'invalid_input', 'message' => 'Message cannot be empty.']);
        exit;
    }

    $db = getDatabaseConnection();

    $trainerIsReceiver = Trainer::getByUserId($db, $receiverId) !== null;
    $trainerIsSender = Trainer::getByUserId($db, $senderId) !== null;

    if (!$trainerIsReceiver && !$trainerIsSender) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You are not allowed to send messages here.']);
        exit;
    }

    $createdAt = date('Y-m-d H:i:s');
    Message::send($db, $senderId, $receiverId, $content);

    echo json_encode([
        'success' => true,
        'sender_id' => $senderId,
        'content' => $content,
        'created_at' => $createdAt,
    ]);
    exit;
?>
