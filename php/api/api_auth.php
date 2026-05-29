<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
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

            $db = getDatabaseConnection();
            $user = User::getByLogin($db, $_POST['username'] ?? '');

            if (!$user || !password_verify($_POST['password'] ?? '', $user->password)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_credentials',
                    'message' => 'Invalid username or password.'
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

        case 'DELETE':
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }
            
            session_destroy();

            jsonResponse([
                'success' => true,
                'redirect' => 'main.php'
            ]);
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
