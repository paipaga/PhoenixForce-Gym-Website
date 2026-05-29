<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/message.class.php');
    require_once('../utils/json.php');

    if (!isset($_SESSION['user_id'])) {
        jsonResponse([
            'success' => false,
            'error' => 'unauthorized',
            'message' => 'You are not allowed to send messages here.'
        ], 401);
    }

    $method = $_POST['_method'] ?? $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'POST':

            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page.'
                ], 403);
                break;
            }

            $senderId = $_SESSION['user_id'];
            $receiverId = trim($_POST['receiver_id'] ?? '');
            $content = trim($_POST['content'] ?? '');

            if (!$receiverId || !$content) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input',
                    'message' => 'Message cannot be empty.'
                ], 400);
                break;
            }

            $db = getDatabaseConnection();

            $trainerIsReceiver = Trainer::getByUserId($db, $receiverId) !== null;
            $trainerIsSender = Trainer::getByUserId($db, $senderId) !== null;

            if (!$trainerIsReceiver && !$trainerIsSender) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You are not allowed to send messages here.'
                ], 403);
                break;
            }

            $createdAt = date('Y-m-d H:i:s');
            Message::send($db, $senderId, $receiverId, $content);

            jsonResponse([
                'success' => true,
                'sender_id' => $senderId,
                'content' => $content,
                'created_at' => $createdAt,
            ]);
            break;

        case 'PUT':

            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf'
                ], 403);
                break;
            }

            $userId = $_SESSION['user_id'];
            $partnerId = trim($_POST['partner_id'] ?? '');

            if (!$partnerId || $partnerId === $userId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input'
                ], 400);
                break;
            }

            $db = getDatabaseConnection();
            Message::hideConversation($db, $userId, $partnerId);

            jsonResponse([
                'success' => true
            ]);
            break;

        case 'GET':
            $sessionUserId = $_SESSION['user_id'];
            $withId = $_GET['with'] ?? '';

            if (!$withId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input',
                    'message' => 'Something went wrong. Please try again.'
                ], 400);
                break;
            }

            $db = getDatabaseConnection();
            $messages = Message::getThread($db, $sessionUserId, $withId);

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                $profileUserId = $_GET['user_id'] ?? $sessionUserId;
                $user = Trainer::getByUserId($db, $profileUserId) ?? User::getByIdAny($db, $profileUserId);

                if (!$user) {
                    jsonResponse(['success' => false, 'error' => 'not_found'], 404);
                    break;
                }

                $isOwner = $sessionUserId === $user->id;
                $conversations = [];
                if ($isOwner) {
                    foreach (Message::getConversations($db, $user->id) as $pid) {
                        $conversations[] = ['member_id' => $pid, 'active' => $withId];
                    }
                }

                require_once('../template/profile.tpl.php');
                header('Content-Type: text/html');
                output_messages($user, $messages, $conversations, $sessionUserId, $isOwner, $db);

            } else {
                jsonResponse([
                    'success' => true,
                    'messages' => array_map(fn($msg) => [
                        'sender_id' => $msg->sender_id,
                        'content' => $msg->content,
                        'created_at' => $msg->created_at,
                    ], $messages),
                ]);
            }
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed',
                'message' => 'Invalid request.',
            ], 405);
            break;

    }


?>
