<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']);
        exit;
    }

    $_POST['username'] = trim($_POST['username'] ?? '');
    if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
        echo json_encode(['success' => false, 'error' => 'invalid_username']);
        exit;
    }

    if (str_contains($_POST['password'] ?? '', ' ')) {
        echo json_encode(['success' => false, 'error' => 'invalid_password']);
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    if (!preg_match("/^[\p{L}\s'\-]+$/u", $name)) {
        echo json_encode(['success' => false, 'error' => 'invalid_name']);
        exit;
    }
    $_POST['name'] = $name;

    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'invalid_email']);
        exit;
    }
    $_POST['email'] = $email;

    $_POST['phone'] = trim($_POST['phone'] ?? '');
    if ($_POST['phone'] !== '' && !preg_match("/^[\d\s\+\-\(\)]+$/", $_POST['phone'])) {
        echo json_encode(['success' => false, 'error' => 'invalid_phone']);
        exit;
    }

    $birthday = $_POST['birthday'] ?? '';
    $parsedDate = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $birthday) {
        echo json_encode(['success' => false, 'error' => 'invalid_birthday']);
        exit;
    }

    $db = getDatabaseConnection();

    try {
        $isTrainer = isset($_POST['isTrainer']) && $_SESSION['is_admin'];
        $user = User::add($db, $_POST);

        if ($isTrainer) {
            $db->prepare('INSERT INTO trainers (user_id, bio) VALUES (?, ?)')->execute([$user->id, '']);
        }

        if (isset($_FILES['profilepic']) && $_FILES['profilepic']['error'] === 0) {
            $tempFile = $_FILES['profilepic']['tmp_name'];
            $img = @imagecreatefromjpeg($tempFile)
                ?: @imagecreatefrompng($tempFile)
                ?: @imagecreatefromgif($tempFile);

            if ($img) {
                $basePath = '../../database/images/users/';
                if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                imagejpeg($img, $basePath . $user->id . '.jpg');
            }
        }

        if (!isset($_SESSION['user_id'])) {
            $_SESSION['user_id'] = $user->id;
            echo json_encode(['success' => true, 'redirect' => 'classes.php']);
        } else {
            echo json_encode(['success' => true, 'redirect' => 'members.php']);
        }
        exit;
    } catch (PDOException $e) {
        $error = str_contains($e->getMessage(), 'users.email') ? 'email_taken' : 'username_taken';
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }
?>
