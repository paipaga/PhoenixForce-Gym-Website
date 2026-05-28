<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../template/profile.tpl.php');
    require_once('../utils/json.php');

    if (!isset($_SESSION['user_id'])) {
        jsonResponse([
            'success' => false,
            'error' => 'unauthorized'
        ], 401);
    }

    switch ($_SERVER['REQUEST_METHOD']) {
        case 'POST':
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf'
                ], 403);
                break;
            }

            $action = $_POST['post_action'] ?? '';

            switch ($action) {
                case 'create':
                    if (!($_SESSION['is_admin'] ?? false)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'unauthorized'
                        ], 403);
                        break;
                    }

                    $_POST['username'] = trim($_POST['username'] ?? '');
                    if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_username'
                        ], 400);
                        break;
                    }

                    if (str_contains($_POST['password'] ?? '', ' ')) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_password'
                        ], 400);
                        break;
                    }

                    $name = trim($_POST['name'] ?? '');
                    if (!preg_match("/^[\p{L}\s'\-]+$/u", $name)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_name'
                        ], 400);
                        break;
                    }
                    $_POST['name'] = $name;

                    $email = strtolower(trim($_POST['email'] ?? ''));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_email'
                        ], 400);
                        break;
                    }
                    $_POST['email'] = $email;

                    $_POST['phone'] = trim($_POST['phone'] ?? '');
                    if ($_POST['phone'] !== '' && !preg_match("/^[\d\s\+\-\(\)]+$/", $_POST['phone'])) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_phone'
                        ], 400);
                        break;
                    }

                    $birthday = $_POST['birthday'] ?? '';
                    $parsedDate = DateTime::createFromFormat('Y-m-d', $birthday);
                    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $birthday) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_birthday'
                        ], 400);
                        break;
                    }

                    $db = getDatabaseConnection();

                    try {
                        $user = User::add($db, $_POST);

                        if (isset($_POST['isTrainer'])) {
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

                        jsonResponse([
                            'success' => true,
                            'redirect' => 'members.php'
                        ]);
                    } catch (PDOException $e) {
                        $error = str_contains($e->getMessage(), 'users.email') ? 'email_taken' : 'username_taken';
                        jsonResponse([
                            'success' => false,
                            'error' => $error
                        ], 409);
                    }
                    break;

                case 'update':
                    $userId = $_POST['user_id'] ?? '';

                    if (!$_SESSION['is_admin'] && $_SESSION['user_id'] !== $userId) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'unauthorized'
                        ], 403);
                        break;
                    }

                    $db = getDatabaseConnection();

                    $targetUser = User::getById($db, $userId);
                    if ($targetUser && $targetUser->isAdmin && $_SESSION['user_id'] !== $userId) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'unauthorized'
                        ], 403);
                        break;
                    }

                    $_POST['username'] = trim($_POST['username'] ?? '');
                    if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_username'
                        ], 400);
                        break;
                    }

                    $name = trim($_POST['name'] ?? '');
                    if (!preg_match("/^[\p{L}\s'\-]+$/u", $name)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_name'
                        ], 400);
                        break;
                    }
                    $_POST['name'] = $name;

                    $email = strtolower(trim($_POST['email'] ?? ''));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_email'
                        ], 400);
                        break;
                    }
                    $_POST['email'] = $email;

                    $_POST['phone'] = trim($_POST['phone'] ?? '');
                    if ($_POST['phone'] !== '' && !preg_match("/^[\d\s\+\-\(\)]+$/", $_POST['phone'])) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_phone'
                        ], 400);
                        break;
                    }

                    $birthday = $_POST['birthday'] ?? '';
                    if ($birthday) {
                        $parsedDate = DateTime::createFromFormat('Y-m-d', $birthday);
                        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $birthday) {
                            jsonResponse([
                                'success' => false,
                                'error' => 'invalid_birthday'
                            ], 400);
                            break;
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
                            imagejpeg($img, $basePath . $userId . '.jpg');
                        }
                    }

                    try {
                        $isTrainer = isset($_POST['isTrainer']) && $_SESSION['is_admin'];
                        $makeAdmin = isset($_POST['isAdmin']) && $_SESSION['is_admin'];
                        User::update($db, $userId, $_POST);

                        if ($isTrainer && !Trainer::getByUserId($db, $userId)) {
                            Trainer::create($db, $userId);
                        }
                        if ($_SESSION['is_admin'] && !$isTrainer) {
                            Trainer::delete($db, $userId);
                        }
                        if ($makeAdmin) {
                            User::setAdmin($db, $userId, true);
                        }
                    } catch (PDOException $e) {
                        $error = str_contains($e->getMessage(), 'users.email') ? 'email_taken' : 'username_taken';
                        jsonResponse([
                            'success' => false,
                            'error' => $error
                        ], 409);
                        break;
                    }

                    if (!empty($_POST['password'])) {
                        if (str_contains($_POST['password'], ' ')) {
                            jsonResponse([
                                'success' => false,
                                'error' => 'invalid_password'
                            ], 400);
                            break;
                        }
                        User::updatePassword($db, $userId, $_POST['password']);
                    }

                    if (Trainer::getByUserId($db, $userId)) {
                        Trainer::updateBio($db, $userId, $_POST['bio'] ?? '');
                        Trainer::updateSpecializations($db, $userId, $_POST['specializations'] ?? []);
                    }

                    jsonResponse([
                        'success' => true
                    ]);
                    break;

                case 'delete':
                    if (!($_SESSION['is_admin'] ?? false)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'unauthorized'
                        ], 403);
                        break;
                    }

                    $targetId = $_POST['user_id'] ?? '';
                    if (!$targetId || $targetId === $_SESSION['user_id']) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_target'
                        ], 400);
                        break;
                    }

                    try {
                        $db = getDatabaseConnection();

                        $targetUser = User::getByIdAny($db, $targetId);
                        if ($targetUser && $targetUser->isAdmin) {
                            jsonResponse([
                                'success' => false,
                                'error' => 'cannot_delete_admin'
                            ], 403);
                            break;
                        }

                        $trainer = Trainer::getByUserId($db, $targetId);
                        if ($trainer) {
                            $classes = ClassModel::getByTrainer($db, $targetId);
                            if (!empty($classes)) {
                                jsonResponse([
                                    'success' => false,
                                    'error' => 'trainer_has_classes'
                                ], 409);
                                break;
                            }
                        }

                        User::delete($db, $targetId);
                        jsonResponse([
                            'success' => true,
                            'redirect' => 'members.php'
                        ]);
                    } catch (PDOException $e) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'server_error'
                        ], 500);
                    }
                    break;

                case 'recover':
                    if (!($_SESSION['is_admin'] ?? false)) {
                        jsonResponse(['success' => false, 'error' => 'unauthorized'], 403);
                        break;
                    }

                    $targetId = $_POST['user_id'] ?? '';
                    if (!$targetId || $targetId === $_SESSION['user_id']) {
                        jsonResponse(['success' => false, 'error' => 'invalid_target'], 400);
                        break;
                    }

                    try {
                        $db = getDatabaseConnection();
                        User::recover($db, $targetId);
                        jsonResponse(['success' => true, 'redirect' => 'profile.php?user_id=' . urlencode($targetId)]);
                    } catch (PDOException $e) {
                        jsonResponse(['success' => false, 'error' => 'server_error'], 500);
                    }
                    break;

                default:
                    jsonResponse([
                        'success' => false,
                        'error' => 'invalid_action'
                    ], 400);
                    break;
            }
            break;

        case 'GET':
            if (!isset($_GET['user_id'])) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input'
                ], 400);
                break;
            }

            $db = getDatabaseConnection();

            $user = Trainer::getByUserId($db, $_GET['user_id']) ?? User::getById($db, $_GET['user_id']);
            if (!$user) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found'
                ], 404);
                break;
            }

            $isOwner = $_SESSION['user_id'] === $user->id;
            $isAdmin = $_SESSION['is_admin'];
            $isTrainer = Trainer::getByUserId($db, $_SESSION['user_id']) !== null;

            if (!$isOwner && !$isAdmin && !$isTrainer && !($user instanceof Trainer)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized'
                ], 403);
                break;
            }

            $classes = $user instanceof Trainer ? ClassModel::getByTrainer($db, $user->id) : [];
            $categories = Category::getAll($db);

            ob_start();
            output_profile($user, $classes, $isOwner, $isAdmin, $categories, $db);
            $html = ob_get_clean();

            jsonResponse([
                'success' => true,
                'data' => [
                    'html' => $html
                ]
            ]);
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed'
            ], 405);
            break;
    }
?>
