<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/class.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../members.php');
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        header('Location: ../login.php');
        exit;
    }

    $targetId = $_POST['user_id'] ?? '';
    if (!$targetId || $targetId === $_SESSION['user_id']) {
        header('Location: ../members.php');
        exit;
    }

    try {
        $db = getDatabaseConnection();

        $trainer = Trainer::getByUserId($db, $targetId);
        $classIds = [];
        if ($trainer) {
            $classes = ClassModel::getByTrainer($db, $targetId);
            $classIds = array_map(fn($c) => $c->id, $classes);
        }

        $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$targetId]);

        $userImg = __DIR__ . '/../../database/images/users/' . $targetId . '.jpg';
        if (file_exists($userImg)) unlink($userImg);

        foreach ($classIds as $classId) {
            $classImg = __DIR__ . '/../../database/images/classes/' . $classId . '.jpg';
            if (file_exists($classImg)) unlink($classImg);
        }
    } catch (PDOException $e) {
        header('Location: ../profile.php?user_id=' . urlencode($targetId));
        exit;
    }

    header('Location: ../members.php');
    exit;
?>
