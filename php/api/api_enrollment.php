<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/enrollment.class.php');
    require_once('../template/class.tpl.php');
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

            try {
                $db = getDatabaseConnection();
                $instanceId = (int) $_POST['instance_id'];

                $isAdmin = $_SESSION['is_admin'] ?? false;
                $targetUserId = ($isAdmin && !empty($_POST['user_id']))
                    ? $_POST['user_id']
                    : $_SESSION['user_id'];

                $trainer = Trainer::getByInstanceId($db, $instanceId);
                if ($trainer && $trainer->id === $targetUserId) {
                    $msg = $isAdmin ? 'This user is the trainer for this class.' : 'You cannot enroll in a class you train.';
                    jsonResponse([
                        'success' => false,
                        'error' => 'trainer_own_class',
                        'message' => $msg,
                    ], 409);
                    break;
                }

                $alreadyEnrolled = in_array($instanceId, Enrollment::getUserInstanceIds($db, $targetUserId));
                if ($alreadyEnrolled) {
                    $msg = $isAdmin ? 'This user is already enrolled in this slot.' : 'You are already enrolled in this class.';
                    jsonResponse([
                        'success' => false,
                        'error' => 'already_enrolled',
                        'message' => $msg,
                    ], 409);
                    break;
                }

                $enrolled = Enrollment::enroll($db, $targetUserId, $instanceId);

                if (!$enrolled) {
                    $msg = $isAdmin ? 'This slot is full - no spots remaining.' : 'This class is full.';
                    jsonResponse([
                        'success' => false,
                        'error' => 'class_full',
                        'message' => $msg,
                    ], 409);
                    break;
                }

                $spots = ClassInstance::getSpotsLeft($db, $instanceId);
                jsonResponse([
                    'success' => true,
                    'available_spots' => $spots
                ]);

            } catch (PDOException $e) {
                jsonResponse([
                    'success' => false,
                    'error' => 'db_error',
                    'message' => 'Something went wrong. Please try again.',
                ], 500);
            }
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

            try {
                $db = getDatabaseConnection();
                $instanceId = (int) $_POST['instance_id'];

                $isAdmin = $_SESSION['is_admin'] ?? false;
                $targetUserId = ($isAdmin && !empty($_POST['user_id']))
                    ? $_POST['user_id']
                    : $_SESSION['user_id'];

                Enrollment::unenroll($db, $targetUserId, $instanceId);

                $spots = ClassInstance::getSpotsLeft($db, $instanceId);
                jsonResponse(['success' => true, 'available_spots' => $spots]);
            } catch (PDOException $e) {
                jsonResponse([
                    'success' => false,
                    'error' => 'db_error',
                    'message' => 'A database error occurred. Please try again.',
                ], 500);
            }
            break;

        case 'GET':
            $instanceId = (int)($_GET['instance_id'] ?? 0);
            if (!$instanceId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'bad_request',
                    'message' => 'Missing instance_id.',
                ], 400);
                break;
            }

            $db = getDatabaseConnection();

            $slot  = ClassInstance::getById($db, $instanceId);
            $class = $slot ? ClassModel::getByInstanceId($db, $instanceId) : null;

            if (!$slot || !$class) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found',
                    'message' => 'Slot not found.',
                ], 404);
                break;
            }

            $userId = $_SESSION['user_id'];
            $isAdmin = $_SESSION['is_admin'];
            $trainer = $class->getTrainer($db);
            $isOwnTrainer = !$isAdmin && $trainer->id === $userId;
            $isEnrolled = in_array($instanceId, Enrollment::getUserInstanceIds($db, $userId));

            $canSeeAttendees = $isAdmin || $isOwnTrainer;
            $currentUser = ($isAdmin && $userId) ? User::getById($db, $userId) : null;

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                header('Content-Type: text/html');
                output_slot($slot, $class, $userId, $isAdmin, $isOwnTrainer, $isEnrolled, $canSeeAttendees, $currentUser, $db);

            } else {
                jsonResponse([
                    'success' => true,
                    'data' => [
                        'id' => $slot->id,
                        'instance_date' => $slot->instanceDate,
                        'start_time' => $slot->startTime,
                        'spots_left' => $slot->spotsLeft,
                        'is_enrolled' => $isEnrolled,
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
