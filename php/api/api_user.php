<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../../database/queries/message.class.php');
    require_once('../template/profile.tpl.php');
    require_once('../utils/json.php');

    $method = $_POST['_method'] ?? $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'POST':
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.'
                ], 403);
                break;
            }

            if (isset($_SESSION['user_id']) && !($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.'
                ], 403);
                break;
            }

            $isAdminCreate = $_SESSION['is_admin'] ?? false;

            $_POST['username'] = trim($_POST['username'] ?? '');
            if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_username',
                    'message' => 'Username can only contain lowercase letters, numbers, and underscores.',
                ], 400);
                break;
            }

            if (str_contains($_POST['password'] ?? '', ' ')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_password',
                    'message' => 'Password cannot contain spaces.',
                ], 400);
                break;
            }

            $name = trim($_POST['name'] ?? '');
            if (!preg_match("/^[\p{L}\s'\-]+$/u", $name)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_name',
                    'message' => 'Name can only contain letters, spaces, hyphens, and apostrophes.',
                ], 400);
                break;
            }
            $_POST['name'] = $name;

            $email = strtolower(trim($_POST['email'] ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_email',
                    'message' => 'Please enter a valid email address.',
                ], 400);
                break;
            }
            $_POST['email'] = $email;

            $_POST['phone'] = trim($_POST['phone'] ?? '');
            if ($_POST['phone'] !== '' && !preg_match("/^[\d\s\+\-\(\)]+$/", $_POST['phone'])) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_phone',
                    'message' => 'Please enter a valid phone number.',
                ], 400);
                break;
            }

            $birthday = $_POST['birthday'] ?? '';
            $parsedDate = DateTime::createFromFormat('Y-m-d', $birthday);
            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $birthday) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_birthday',
                    'message' => 'Please enter a valid date of birth.',
                ], 400);
                break;
            }

            $db = getDatabaseConnection();

            try {
                $user = User::add($db, $_POST);

                if ($isAdminCreate && isset($_POST['isTrainer'])) {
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

                jsonResponse($isAdminCreate ? ['success' => true, 'redirect' => 'members.php']
                    : ['success' => true]
                );

            } catch (PDOException $e) {
                $isEmail = str_contains($e->getMessage(), 'users.email');
                jsonResponse([
                    'success' => false,
                    'error' => $isEmail ? 'email_taken' : 'username_taken',
                    'message' => $isEmail ? 'That email is already in use by another account.' : 'That username is already taken.',
                ], 409);
            }
            break;

        case 'PUT':
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            $userId = $_POST['user_id'] ?? '';

            if (!$_SESSION['is_admin'] && $_SESSION['user_id'] !== $userId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            $db = getDatabaseConnection();

            $targetUser = User::getByIdAny($db, $userId);
            if (!$targetUser) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found',
                    'message' => 'User not found.'
                ], 404);
                break;
            }

            if ($targetUser->isDeleted()) {
                if (!($_SESSION['is_admin'] ?? false)) {
                    jsonResponse([
                        'success' => false,
                        'error' => 'unauthorized',
                        'message' => 'You do not have permission to do this.'
                    ], 403);
                    break;
                }
                User::recover($db, $userId);
                jsonResponse([
                    'success' => true,
                ]);
                break;
            }

            if ($targetUser->isAdmin && $_SESSION['user_id'] !== $userId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            $_POST['username'] = trim($_POST['username'] ?? '');
            if (!preg_match('/^[a-z0-9_]+$/', $_POST['username'])) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_username',
                    'message' => 'Username can only contain lowercase letters, numbers, and underscores.',
                ], 400);
                break;
            }

            $name = trim($_POST['name'] ?? '');
            if (!preg_match("/^[\p{L}\s'\-]+$/u", $name)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_name',
                    'message' => 'Name can only contain letters, spaces, hyphens, and apostrophes.',
                ], 400);
                break;
            }
            $_POST['name'] = $name;

            $email = strtolower(trim($_POST['email'] ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_email',
                    'message' => 'Please enter a valid email address.',
                ], 400);
                break;
            }
            $_POST['email'] = $email;

            $_POST['phone'] = trim($_POST['phone'] ?? '');
            if ($_POST['phone'] !== '' && !preg_match("/^[\d\s\+\-\(\)]+$/", $_POST['phone'])) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_phone',
                    'message' => 'Please enter a valid phone number.',
                ], 400);
                break;
            }

            $birthday = $_POST['birthday'] ?? '';
            if ($birthday) {
                $parsedDate = DateTime::createFromFormat('Y-m-d', $birthday);
                if (!$parsedDate || $parsedDate->format('Y-m-d') !== $birthday) {
                    jsonResponse([
                        'success' => false,
                        'error' => 'invalid_birthday',
                        'message' => 'Please enter a valid date of birth.',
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
                $isEmail = str_contains($e->getMessage(), 'users.email');
                jsonResponse([
                    'success' => false,
                    'error' => $isEmail ? 'email_taken' : 'username_taken',
                    'message' => $isEmail ? 'That email is already in use by another account.' : 'That username is already taken.',
                ], 409);
                break;
            }

            if (!empty($_POST['password'])) {
                if (str_contains($_POST['password'], ' ')) {
                    jsonResponse([
                        'success' => false,
                        'error' => 'invalid_password',
                        'message' => 'Password cannot contain spaces.',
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

        case 'DELETE':
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }
            
            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            $targetId = $_POST['user_id'] ?? '';
            if (!$targetId || $targetId === $_SESSION['user_id']) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_target',
                    'message' => 'Something went wrong. Please try again.',
                ], 400);
                break;
            }

            try {
                $db = getDatabaseConnection();

                $targetUser = User::getByIdAny($db, $targetId);
                if ($targetUser && $targetUser->isAdmin) {
                    jsonResponse([
                        'success' => false,
                        'error' => 'cannot_delete_admin',
                        'message' => 'Admin accounts cannot be deleted.',
                    ], 403);
                    break;
                }

                $trainer = Trainer::getByUserId($db, $targetId);
                if ($trainer) {
                    $classes = ClassModel::getByTrainer($db, $targetId);
                    if (!empty($classes)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'trainer_has_classes',
                            'message' => 'This trainer still has classes assigned. Remove or reassign their classes before deleting.',
                        ], 409);
                        break;
                    }
                }

                User::delete($db, $targetId);

                foreach (['jpg', 'png', 'avif'] as $ext) {
                    $imgPath = __DIR__ . '/../../database/images/users/' . $targetId . '.' . $ext;
                    if (file_exists($imgPath)) unlink($imgPath);
                }

                jsonResponse([
                    'success' => true,
                ]);
            } catch (PDOException $e) {
                jsonResponse([
                    'success' => false,
                    'error' => 'server_error',
                    'message' => 'A server error occurred. Please try again.',
                ], 500);
            }
            break;

        case 'GET':
            if (!isset($_GET['user_id'])) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input',
                    'message' => 'Something went wrong. Please try again.',
                ], 400);
                break;
            }

            $db = getDatabaseConnection();

            $user = Trainer::getByUserId($db, $_GET['user_id']) ?? User::getByIdAny($db, $_GET['user_id']);
            if (!$user) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found',
                    'message' => 'User not found.',
                ], 404);
                break;
            }

            $isOwner = $_SESSION['user_id'] === $user->id;
            $isAdmin = $_SESSION['is_admin'];
            $isTrainer = Trainer::getByUserId($db, $_SESSION['user_id']) !== null;

            if (!$isOwner && !$isAdmin && !$isTrainer && !($user instanceof Trainer)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            $classes = $user instanceof Trainer ? ClassModel::getByTrainer($db, $user->id) : [];
            $categories = Category::getAll($db);
            $sessionUserId = $_SESSION['user_id'] ?? '';

            $messages = [];
            $conversations = [];
            if ($isOwner) {
                $partnerIds = Message::getConversations($db, $user->id);
                $activeWith = $_GET['with'] ?? ($partnerIds[0] ?? null);
                foreach ($partnerIds as $pid) {
                    $conversations[] = ['member_id' => $pid, 'active' => $activeWith];
                }
                if ($activeWith) {
                    $messages = Message::getThread($db, $user->id, $activeWith);
                }
            } elseif ($user instanceof Trainer) {
                $messages = Message::getThread($db, $sessionUserId, $user->id);
            }

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                header('Content-Type: text/html');
                output_profile($user, $classes, $isOwner, $isAdmin, $categories, $db, $messages, $conversations, $sessionUserId);
                
            } else {
                jsonResponse([
                    'success' => true,
                    'data' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'birthday' => $user->birthday,
                        'is_admin' => $user->isAdmin,
                        'bio' => $user instanceof Trainer ? $user->bio : null,
                    ]
                ]);
            }
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed',
                'message' => 'Something went wrong. Please try again.',
            ], 405);
            break;
    }
?>
