<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/category.class.php');
    require_once('../template/main.tpl.php');
    require_once('../utils/json.php');

    if (!isset($_SESSION['user_id'])) {
        jsonResponse([
            'success' => false,
            'error' => 'unauthorized',
            'message' => 'You must be logged in to do this.',
        ], 401);
    }

    $method = $_POST['_method'] ?? $_SERVER['REQUEST_METHOD'];

    switch ($method) {

        case 'POST':
            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
            }
            
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
            }

            $name = strtolower(trim($_POST['name'] ?? ''));
            if (strlen($name) < 2 || strlen($name) > 30 || !preg_match('/^[a-z][a-z ]*[a-z]$|^[a-z]{2}$/', $name)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_name',
                    'message' => 'Category name must be 2-30 letters (and spaces).',
                ], 400);
                break;
            }

            try {
                $db = getDatabaseConnection();
                Category::create($db, $name);
                jsonResponse(['success' => true, 'name' => $name]);
            } catch (PDOException $e) {
                $isTaken = str_contains($e->getMessage(), 'categories.name');
                jsonResponse([
                    'success' => false,
                    'error' => $isTaken ? 'name_taken' : 'db_error',
                    'message' => $isTaken ? 'That category already exists.' : 'A database error occurred. Please try again.',
                ], $isTaken ? 409 : 500);
            }
            break;

        case 'DELETE':
            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
            }

            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
            }

            $name = trim($_POST['name'] ?? '');
            if (!$name) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid',
                    'message' => 'Category name is required.',
                ], 400);
                break;
            }

            try {
                $db = getDatabaseConnection();
                Category::delete($db, $name);
                jsonResponse(['success' => true]);
            } catch (PDOException $e) {
                jsonResponse([
                    'success' => false,
                    'error' => 'db_error',
                    'message' => 'A database error occurred. Please try again.',
                ], 500);
            }
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed',
                'message' => 'Method not allowed.',
            ], 405);
            break;
    }
?>
