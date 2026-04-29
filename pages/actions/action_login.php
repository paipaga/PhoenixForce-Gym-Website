<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/users.php');

    $db = getDatabaseConnection();
    $user = getUserByUsername($db, $_POST['username']);

    if (!$user || $user['password'] !== sha1($_POST['password'])) {
        header('Location: ../login.php?error=invalid_credentials');
        exit;
    }

    $_SESSION['username'] = $user['username'];
    header('Location: ../classes.php');
    exit;
?>