<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../../database/queries/message.class.php');
    require_once('../template/common.tpl.php');
    require_once('../template/profile.tpl.php');

    $db = getDatabaseConnection();

    if (!isset($_GET['user_id']) || !isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $isAdmin = $_SESSION['is_admin'];
    $sessionUserId = $_SESSION['user_id'];
    $user = Trainer::getByUserId($db, $_GET['user_id']) ?? ($isAdmin ? User::getByIdAny($db, $_GET['user_id']) : User::getById($db, $_GET['user_id']));
    if (!$user) {
        header('Location: main.php');
        exit;
    }

    $isOwner = $sessionUserId === $user->id;
    $isTrainer = Trainer::getByUserId($db, $sessionUserId) !== null;

    if (!$isOwner && !$isAdmin && !$isTrainer && !($user instanceof Trainer)) {
        header('Location: main.php');
        exit;
    }

    $classes = $user instanceof Trainer ? ClassModel::getByTrainer($db, $user->id) : [];
    $categories = Category::getAll($db);

    $messages = [];
    $conversations = [];
    if ($user instanceof Trainer) {
        if ($isOwner) {
            $memberIds = Message::getConversations($db, $user->id);
            $activeWith = $_GET['with'] ?? ($memberIds[0] ?? null);
            foreach ($memberIds as $mid) {
                $conversations[] = ['member_id' => $mid, 'active' => $activeWith];
            }
            if ($activeWith) {
                $messages = Message::getThread($db, $user->id, $activeWith);
            }
        } else {
            $messages = Message::getThread($db, $sessionUserId, $user->id);
        }
    }

    start_html($user->name, 'members');
    output_profile($user, $classes, $isOwner, $isAdmin, $categories, $db, $messages, $conversations, $sessionUserId);
    end_html();
?>
