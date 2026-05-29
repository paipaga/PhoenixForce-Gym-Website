<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/message.class.php');

    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'error' => 'unauthorized',
            'message' => 'You are not allowed to send messages here.'
        ]);
        exit;
    }

    $sessionUserId = $_SESSION['user_id'];
    $withId = $_GET['with'] ?? '';

    if (!$withId) {
        echo json_encode([
            'success' => false,
            'error' => 'invalid_input',
            'message' => 'Something went wrong. Please try again.'
        ]);
        exit;
    }

    $db = getDatabaseConnection();

    $isTrainer = Trainer::getByUserId($db, $sessionUserId);

    if ($isTrainer === null) {
        echo json_encode([
            'success' => false,
            'error' => 'unauthorized',
            'message' => 'You are not allowed to send messages here.'
        ]);
        exit;
    }

    $messages = Message::getThread($db, $sessionUserId, $withId);

    echo json_encode([
        'success'  => true,
        'messages' => array_map(fn($msg) => [
            'sender_id' => $msg->sender_id,
            'content' => $msg->content,
            'created_at' => $msg->created_at,
        ], $messages),
    ]);
    exit;
?>
