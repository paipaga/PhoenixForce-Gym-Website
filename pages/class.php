<?php
    require_once('../database/connection.php');
    require_once('../database/queries/classes.php');
    require_once('../database/queries/users.php');
    require_once('template/common.php');
    require_once('template/class.php');

    $db = getDatabaseConnection();
    generateInstances($db);

    $class = getClassById($db, $_GET['class_id'] ?? '');
    $class['schedule'] = getClassSchedule($db, $_GET['class_id'] ?? '');
    $class['enrolled'] = isset($_SESSION['user_id']) ? getEnrolledInstances($db, $_SESSION['user_id']) : [];

    start_html($class['class_name'], 'classes');
    output_class($class);
    end_html();
?>