<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../pages/main.php');
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        header('Location: ../pages/login.php');
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        header('Location: ../pages/classes.php');
        exit;
    }

    $classId = $_POST['class_id'] ?? '';
    if (!$classId) {
        header('Location: ../pages/classes.php');
        exit;
    }

    try {
        $db = getDatabaseConnection();

        ClassModel::delete($db, $classId);

        $classImg = __DIR__ . '/../../database/images/classes/' . $classId . '.jpg';
        if (file_exists($classImg)) unlink($classImg);
    } catch (PDOException $e) {
        header('Location: ../pages/class.php?class_id=' . urlencode($classId));
        exit;
    }

    header('Location: ../pages/classes.php');
    exit;
?>
