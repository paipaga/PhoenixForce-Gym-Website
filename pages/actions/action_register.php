<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/users.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../classes.php');
        exit;
    }
    
    $db = getDatabaseConnection();

    if (isset($_FILES['profilepic']) && $_FILES['profilepic']['error'] === 0) {
        $tempFile = $_FILES['profilepic']['tmp_name'];
        $img = @imagecreatefromjpeg($tempFile)
            ?: @imagecreatefrompng($tempFile)
            ?: @imagecreatefromgif($tempFile);

        if ($img) {
            $basePath = '../../database/images/avatars/';
            if (!is_dir($basePath)) mkdir($basePath, 0777, true);
            $filename = $_POST['username'] . '.jpg';
            imagejpeg($img, $basePath . $filename);
        }
    }

    try {
        addUser($db, $_POST);
        $_SESSION['username'] = $_POST['username'];
        header('Location: ../classes.php');
        exit;
    } catch (PDOException $e) {
        header('Location: ../register.php?error=already_exists');
        exit;
    }
?>