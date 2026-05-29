<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');
    require_once('../template/classes.tpl.php');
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
            $db = getDatabaseConnection();

            $filterTrainer = $_GET['trainer'] ?? 'all';
            $filterCategory = $_GET['category'] ?? 'all';
            $filterDay = $_GET['day'] ?? 'all';
            $filterTime = $_GET['time'] ?? 'all';

            $classes = ClassModel::getAll($db, [
                'category' => $filterCategory,
                'trainer' => $filterTrainer,
                'day' => $filterDay,
                'time' => $filterTime,
            ]);

            $isAdmin = $_SESSION['is_admin'] ?? 0;

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                header('Content-Type: text/html');
                output_cards($classes, $db, $isAdmin, $filterTrainer, $filterCategory, $filterDay, $filterTime);
                
            } else {
                jsonResponse([
                    'success' => true,
                    'data' => array_map(fn($class) => [
                        'id' => $class->id,
                        'name' => $class->name,
                        'trainer_id' => $class->trainer_id,
                        'duration' => $class->duration,
                        'capacity' => $class->capacity,
                        'description_short' => $class->descriptionShort,
                        'description_long' => $class->descriptionLong,
                        'difficulty' => $class->difficulty,
                    ], $classes),
                ]);
            }
            
        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed',
                'message' => 'Something went wrong. Please try again.',
            ], 405);
            break;
    }
?>
