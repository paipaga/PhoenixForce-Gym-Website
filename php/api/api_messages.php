<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/message.class.php');

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You are not allowed to send messages here.']);
        exit;
    }

    $sessionUserId = $_SESSION['user_id'];
    $withId = $_GET['with'] ?? '';

    if (!$withId) {
        echo json_encode(['success' => false, 'error' => 'invalid_input', 'message' => 'Something went wrong. Please try again.']);
        exit;
    }

    $db = getDatabaseConnection();

    if (Trainer::getByUserId($db, $sessionUserId) === null) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You are not allowed to send messages here.']);
        exit;
    }

    $messages = Message::getThread($db, $sessionUserId, $withId);

    echo json_encode([
        'success'  => true,
        'messages' => array_map(fn($m) => [
            'sender_id'  => $m->sender_id,
            'content'    => $m->content,
            'created_at' => $m->created_at,
        ], $messages),
    ]);
    exit;
?>
