<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']);
        exit;
    }

    $db = getDatabaseConnection();
    $user = User::getByLogin($db, $_POST['username']);

    if (!$user || $user->password !== sha1($_POST['password'])) {
        echo json_encode(['success' => false, 'error' => 'invalid_credentials']);
        exit;
    }

    $_SESSION['user_id'] = $user->id;
    $_SESSION['is_admin'] = $user->isAdmin;
    echo json_encode(['success' => true, 'redirect' => 'classes.php']);
    exit;
?>
