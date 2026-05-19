<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/trainer.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    $db = getDatabaseConnection();
    $user_id = $_POST['user_id'];

    if (!$_SESSION['is_admin'] && $_SESSION['user_id'] !== $user_id) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    $targetUser = User::getById($db, $user_id);
    if ($targetUser && $targetUser->isAdmin && $_SESSION['user_id'] !== $user_id) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    $_POST['username'] = trim($_POST['username'] ?? '');
    if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
        echo json_encode(['success' => false, 'error' => 'invalid_username']);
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
    if ($birthday) {
        $parsedDate = DateTime::createFromFormat('Y-m-d', $birthday);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $birthday) {
            echo json_encode(['success' => false, 'error' => 'invalid_birthday']);
            exit;
        }
    }

    $_POST['bio'] = trim($_POST['bio'] ?? '');

    if (isset($_FILES['profilepic']) && $_FILES['profilepic']['error'] === 0) {
        $tempFile = $_FILES['profilepic']['tmp_name'];
        $img = @imagecreatefromjpeg($tempFile)
            ?: @imagecreatefrompng($tempFile)
            ?: @imagecreatefromgif($tempFile);

        if ($img) {
            $basePath = '../../database/images/users/';
            if (!is_dir($basePath)) mkdir($basePath, 0777, true);
            imagejpeg($img, $basePath . $user_id . '.jpg');
        }
    }

    try {
        $isTrainer = isset($_POST['isTrainer']) && $_SESSION['is_admin'];
        $makeAdmin = isset($_POST['isAdmin']) && $_SESSION['is_admin'];
        User::update($db, $user_id, $_POST);
        if ($isTrainer && !Trainer::getByUserId($db, $user_id)) {
            Trainer::create($db, $user_id);
        }
        if ($_SESSION['is_admin'] && !$isTrainer) {
            Trainer::delete($db, $user_id);
        }
        if ($makeAdmin) {
            User::setAdmin($db, $user_id, true);
        }
    } catch (PDOException $e) {
        $error = str_contains($e->getMessage(), 'users.email') ? 'email_taken' : 'username_taken';
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }

    if (!empty($_POST['password'])) {
        if (str_contains($_POST['password'], ' ')) {
            echo json_encode(['success' => false, 'error' => 'invalid_password']);
            exit;
        }
        User::updatePassword($db, $user_id, $_POST['password']);
    }

    if (Trainer::getByUserId($db, $user_id)) {
        Trainer::updateBio($db, $user_id, $_POST['bio'] ?? '');
        Trainer::updateSpecializations($db, $user_id, $_POST['specializations'] ?? []);
    }

    echo json_encode([
        'success'         => true,
        'name'            => $_POST['name'],
        'username'        => $_POST['username'],
        'email'           => $_POST['email'],
        'phone'           => $_POST['phone'],
        'bio'             => $_POST['bio'] ?? '',
        'specializations' => $_POST['specializations'] ?? [],
    ]);
    exit;
?>
