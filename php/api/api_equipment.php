<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/equipment.class.php');
    require_once('../template/equipment.tpl.php');
    require_once('../utils/images.php');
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
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            $zoneId = (int) ($_POST['zone_id'] ?? 0);

            $name = trim($_POST['name'] ?? '');
            if (!preg_match("/^[\p{L}\p{N}\s'\-\(\)&!]+$/u", $name)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_name',
                    'message' => 'Please fill in all required fields correctly.',
                ], 400);
                break;
            }
            $name = ucwords(strtolower($name));

            $desc = trim($_POST['description'] ?? '');
            $quantity = (int) ($_POST['quantity'] ?? 1);

            if (!$zoneId || !$name || $quantity < 0) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid',
                    'message' => 'Please fill in all required fields correctly.',
                ], 400);
                break;
            }

            try {
                $db = getDatabaseConnection();

                $id = Equipment::add($db, [
                    'zone_id' => $zoneId,
                    'name' => $name,
                    'description' => $desc,
                    'quantity' => $quantity,
                ]);

                if (isset($_FILES['picture']) && $_FILES['picture']['error'] === 0) {
                    $tmp = $_FILES['picture']['tmp_name'];
                    $img = @imagecreatefromjpeg($tmp)
                        ?: @imagecreatefrompng($tmp)
                        ?: @imagecreatefromgif($tmp);
                    if ($img) {
                        $basePath = '../../database/images/equipment/';
                        if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                        imagejpeg($img, $basePath . $id . '.jpg');
                    }
                }

                jsonResponse([
                    'success' => true,
                    'id' => $id
                ]);

            } catch (PDOException $e) {
                $isNameTaken = str_contains($e->getMessage(), 'equipment.name');
                jsonResponse([
                    'success' => false,
                    'error' => $isNameTaken ? 'name_taken' : 'db_error',
                    'message' => $isNameTaken ? 'An equipment with that name already exists.' : 'A database error occurred. Please try again.',
                ], $isNameTaken ? 409 : 500);
            }
            break;

        case 'PUT':
            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            $id = (int) ($_POST['id'] ?? 0);

            $name = trim($_POST['name'] ?? '');
            if (!preg_match("/^[\p{L}\p{N}\s'\-\(\)&!]+$/u", $name)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_name',
                    'message' => 'Please fill in all required fields correctly.',
                ], 400);
                break;
            }
            $name = ucwords(strtolower($name));

            $desc = trim($_POST['description'] ?? '');
            $quantity = (int) ($_POST['quantity'] ?? 0);

            if (!$id || !$name || $quantity < 0) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid',
                    'message' => 'Please fill in all required fields correctly.',
                ], 400);
                break;
            }

            try {
                $db = getDatabaseConnection();
                $item = Equipment::getById($db, $id);

                if (!$item) {
                    jsonResponse([
                        'success' => false,
                        'error' => 'not_found',
                        'message' => 'Equipment not found.',
                    ], 404);
                    break;
                }

                Equipment::update($db, $id, [
                    'zone_id' => $item->zone_id,
                    'name' => $name,
                    'description' => $desc,
                    'quantity' => $quantity,
                ]);

                if (isset($_FILES['picture']) && $_FILES['picture']['error'] === 0) {
                    $tmp = $_FILES['picture']['tmp_name'];
                    $img = @imagecreatefromjpeg($tmp)
                        ?: @imagecreatefrompng($tmp)
                        ?: @imagecreatefromgif($tmp);
                    if ($img) {
                        $basePath = '../../database/images/equipment/';
                        if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                        imagejpeg($img, $basePath . $id . '.jpg');
                    }
                }

                jsonResponse(['success' => true]);

            } catch (PDOException $e) {
                $isNameTaken = str_contains($e->getMessage(), 'equipment.name');
                jsonResponse([
                    'success' => false,
                    'error' => $isNameTaken ? 'name_taken' : 'db_error',
                    'message' => $isNameTaken ? 'An equipment with that name already exists.' : 'A database error occurred. Please try again.',
                ], $isNameTaken ? 409 : 500);
            }
            break;

        case 'DELETE':
            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            $id = (int) ($_POST['id'] ?? 0);
            if (!$id) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found',
                    'message' => 'The item could not be found.',
                ], 404);
                break;
            }

            try {
                $db = getDatabaseConnection();
                Equipment::delete($db, $id);

                foreach (['jpg', 'png', 'avif'] as $ext) {
                    $imgPath = __DIR__ . '/../../database/images/equipment/' . $id . '.' . $ext;
                    if (file_exists($imgPath)) unlink($imgPath);
                }

                jsonResponse([
                    'success' => true
                ]);

            } catch (PDOException $e) {
                jsonResponse([
                    'success' => false,
                    'error' => 'db_error',
                    'message' => 'A database error occurred. Please try again.',
                ], 500);
            }
            break;

        case 'GET':
            $id = (int) ($_GET['id'] ?? 0);
            if (!$id) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input',
                    'message' => 'Missing equipment id.',
                ], 400);
            }

            $db = getDatabaseConnection();
            $item = Equipment::getById($db, $id);

            if (!$item) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found',
                    'message' => 'Equipment not found.',
                ], 404);
            }

            $isAdmin = $_SESSION['is_admin'] ?? false;

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                header('Content-Type: text/html');
                output_equipment_card($item, $isAdmin);

            } else {
                jsonResponse([
                    'success' => true,
                    'data' => [
                        'id' => $item->id,
                        'zone_id' => $item->zone_id,
                        'name' => $item->name,
                        'description' => $item->description,
                        'quantity' => $item->quantity,
                    ],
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
