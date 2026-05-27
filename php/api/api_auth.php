<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
    require_once('../utils/json.php');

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
                case 'register':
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

                        $_SESSION['user_id'] = $user->id;
                        $_SESSION['is_admin'] = false;

                        jsonResponse([
                            'success' => true,
                            'redirect' => 'classes.php'
                        ]);
                    } catch (PDOException $e) {
                        $error = str_contains($e->getMessage(), 'users.email') ? 'email_taken' : 'username_taken';
                        jsonResponse([
                            'success' => false,
                            'error' => $error
                        ], 409);
                    }
                    break;

                case 'login':
                    $db = getDatabaseConnection();
                    $user = User::getByLogin($db, $_POST['username'] ?? '');

                    if (!$user || !password_verify($_POST['password'] ?? '', $user->password)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_credentials'
                        ], 401);
                        break;
                    }

                    $_SESSION['user_id'] = $user->id;
                    $_SESSION['is_admin'] = $user->isAdmin;

                    jsonResponse([
                        'success' => true,
                        'redirect' => 'classes.php'
                    ]);
                    break;

                case 'logout':
                    session_destroy();

                    jsonResponse([
                        'success' => true,
                        'redirect' => 'main.php'
                    ]);
                    break;

                default:
                    jsonResponse([
                        'success' => false,
                        'error' => 'invalid_action'
                    ], 400);
                    break;
            }
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed'
            ], 405);
            break;
    }
?>
