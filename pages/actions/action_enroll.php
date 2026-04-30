<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/users.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../classes.php');
        exit;
    }

    if (!isset($_SESSION['username'])) {
        header('Location: ../login.php');
        exit;
    }

    $db = getDatabaseConnection();
    
    try {
        enrollUser($db, $_SESSION['username'], $_POST['schedule_id'], $_POST['class_name']);
        header('Location: ../class.php?name=' . urlencode($_POST['class_name']));
        exit;
    } catch (PDOException $e) {
        header('Location: ../class.php?name=' . urlencode($_POST['class_name']) . '&error=already_enrolled');
        exit;
    }
?>