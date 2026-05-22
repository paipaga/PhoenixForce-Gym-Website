<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/enrollment.class.php');
    require_once('../template/class.php');
    require_once('../utils/images.php');

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        exit;
    }

    $instanceId = (int)($_GET['instance_id'] ?? 0);
    if (!$instanceId) {
        http_response_code(400);
        exit;
    }

    $db = getDatabaseConnection();

    $slot  = ClassInstance::getById($db, $instanceId);
    $class = $slot ? ClassModel::getByInstanceId($db, $instanceId) : null;

    if (!$slot || !$class) {
        http_response_code(404);
        exit;
    }

    $userId          = $_SESSION['user_id'];
    $isAdmin         = $_SESSION['is_admin'];
    $trainer         = $class->getTrainer($db);
    $isOwnTrainer    = !$isAdmin && $trainer->id === $userId;
    $isEnrolled      = in_array($instanceId, Enrollment::getUserInstanceIds($db, $userId));
    
    $canSeeAttendees = $isAdmin || $isOwnTrainer;
    $currentUser     = ($isAdmin && $userId) ? User::getById($db, $userId) : null;

    output_slot($slot, null, $class, $userId, $isAdmin, $isOwnTrainer, $isEnrolled, $canSeeAttendees, $currentUser, $db);
?>
