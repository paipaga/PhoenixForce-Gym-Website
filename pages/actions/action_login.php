<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/users.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../login.php');
        exit;
    }

    $db = getDatabaseConnection();
    $user = getUserByLogin($db, $_POST['username']);

    if (!$user || $user['password'] !== sha1($_POST['password'])) {
        header('Location: ../login.php?error=invalid_credentials');
        exit;
    }

    $_SESSION['user_id'] = $user['id'];
    header('Location: ../classes.php');
    exit;
?>