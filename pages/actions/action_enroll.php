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
    
    enrollUser($db, $_SESSION['username'], $_POST['instance_id']);
    header('Location: ../class.php?name=' . urlencode($_POST['class_name']));
    exit;
    
?>