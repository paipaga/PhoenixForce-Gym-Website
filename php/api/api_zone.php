<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/gym_zone.class.php');
    require_once('../../database/queries/equipment.class.php');
    require_once('../template/main.tpl.php');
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

            try {
                $db = getDatabaseConnection();
                $id = Gym_zone::add($db, ['name' => $name, 'description' => $desc]);

                if (isset($_FILES['picture']) && $_FILES['picture']['error'] === 0) {
                    $tmp = $_FILES['picture']['tmp_name'];
                    $img = @imagecreatefromjpeg($tmp)
                        ?: @imagecreatefrompng($tmp)
                        ?: @imagecreatefromgif($tmp);
                    if ($img) {
                        $basePath = '../../database/images/zones/';
                        if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                        imagejpeg($img, $basePath . $id . '.jpg');
                    }
                }

                jsonResponse(['success' => true, 'id' => $id]);

            } catch (PDOException $e) {
                $isNameTaken = str_contains($e->getMessage(), 'gym_zones.name');
                jsonResponse([
                    'success' => false,
                    'error' => $isNameTaken ? 'name_taken' : 'db_error',
                    'message' => $isNameTaken ? 'A zone with that name already exists.' : 'A database error occurred. Please try again.',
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
                    'error' => 'invalid',
                    'message' => 'Please fill in all required fields correctly.',
                ], 400);
                break;
            }
            $name = ucwords(strtolower($name));

            $desc = trim($_POST['description'] ?? '');

            try {
                $db = getDatabaseConnection();
                $zone = Gym_zone::getById($db, $id);

                if (!$zone) {
                    jsonResponse([
                        'success' => false,
                        'error' => 'not_found',
                        'message' => 'Zone not found.',
                    ], 404);
                    break;
                }

                Gym_zone::update($db, $id, ['name' => $name, 'description' => $desc]);

                if (isset($_FILES['picture']) && $_FILES['picture']['error'] === 0) {
                    $tmp = $_FILES['picture']['tmp_name'];
                    $img = @imagecreatefromjpeg($tmp)
                        ?: @imagecreatefrompng($tmp)
                        ?: @imagecreatefromgif($tmp);
                    if ($img) {
                        $basePath = '../../database/images/zones/';
                        if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                        imagejpeg($img, $basePath . $id . '.jpg');
                    }
                }

                jsonResponse(['success' => true]);

            } catch (PDOException $e) {
                $isNameTaken = str_contains($e->getMessage(), 'gym_zones.name');
                jsonResponse([
                    'success' => false,
                    'error' => $isNameTaken ? 'name_taken' : 'db_error',
                    'message' => $isNameTaken ? 'A zone with that name already exists.' : 'A database error occurred. Please try again.',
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
                    'message' => 'Zone not found.',
                ], 404);
                break;
            }

            try {
                $db = getDatabaseConnection();

                if (!empty(Equipment::getByZone($db, $id))) {
                    jsonResponse([
                        'success' => false,
                        'error' => 'has_equipment',
                        'message' => 'Cannot delete a zone that still has equipment. Remove the equipment first.',
                    ], 409);
                    break;
                }

                Gym_zone::delete($db, $id);

                foreach (['jpg', 'png', 'avif'] as $ext) {
                    $imgPath = __DIR__ . '/../../database/images/zones/' . $id . '.' . $ext;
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
                    'message' => 'Missing zone id.',
                ], 400);
            }

            $db = getDatabaseConnection();
            $zone = Gym_zone::getById($db, $id);

            if (!$zone) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found',
                    'message' => 'Zone not found.',
                ], 404);
            }

            $isAdmin = $_SESSION['is_admin'] ?? false;

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                header('Content-Type: text/html');
                output_zone_card($zone, $isAdmin);
            } else {
                jsonResponse([
                    'success' => true,
                    'data' => [
                        'id' => $zone->id,
                        'name' => $zone->zone_name,
                        'description' => $zone->description,
                    ],
                ]);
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
