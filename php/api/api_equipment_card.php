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
