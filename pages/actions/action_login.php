<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../login.php');
        exit;
    }

    $db = getDatabaseConnection();
    $user = User::getByLogin($db, $_POST['username']);

    if (!$user || $user->password !== sha1($_POST['password'])) {
        header('Location: ../login.php?error=invalid_credentials');
        exit;
    }

    $_SESSION['user_id'] = $user->id;
    $_SESSION['is_admin'] = $user->isAdmin;
    header('Location: ../classes.php');
    exit;
?>
