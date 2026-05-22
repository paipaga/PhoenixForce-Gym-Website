<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/class.class.php');

    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']);
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']);
        exit;
    }

    $targetId = $_POST['user_id'] ?? '';
    if (!$targetId || $targetId === $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'error' => 'invalid_target']);
        exit;
    }

    try {
        $db = getDatabaseConnection();

        $targetUser = User::getById($db, $targetId);
        if ($targetUser && $targetUser->isAdmin) {
            echo json_encode(['success' => false, 'error' => 'cannot_delete_admin']);
            exit;
        }

        $trainer = Trainer::getByUserId($db, $targetId);
        if ($trainer) {
            $classes = ClassModel::getByTrainer($db, $targetId);
            if (!empty($classes)) {
                echo json_encode(['success' => false, 'error' => 'trainer_has_classes']);
                exit;
            }
        }

        User::delete($db, $targetId);
        echo json_encode(['success' => true, 'redirect' => 'members.php']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'server_error']);
    }
?>
