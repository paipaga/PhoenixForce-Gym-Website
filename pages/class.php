<?php
    require_once('../database/connection.php');
    require_once('../database/queries/classes.php');
    require_once('template/common.php');
    require_once('template/class.php');

    $db = getDatabaseConnection();
    $class = getClassByName($db, $_GET['name']);
    $class['schedule'] = getClassSchedule($db, $_GET['name']);
    $class['enrolled'] = isset($_SESSION['username']) ? getEnrolledSlots($db, $_SESSION['username']) : [];

    start_html($class['class_name'], 'classes');
    output_class($class);
    end_html();
?>