<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../classes.php');
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        header('Location: ../login.php');
        exit;
    }

    $classId = $_POST['class_id'] ?? '';
    if (!$classId) {
        header('Location: ../classes.php');
        exit;
    }

    try {
        $db = getDatabaseConnection();

        ClassModel::delete($db, $classId);

        $classImg = __DIR__ . '/../../database/images/classes/' . $classId . '.jpg';
        if (file_exists($classImg)) unlink($classImg);
    } catch (PDOException $e) {
        header('Location: ../class.php?class_id=' . urlencode($classId));
        exit;
    }

    header('Location: ../classes.php');
    exit;
?>
