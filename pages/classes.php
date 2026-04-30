<?php
    require_once('../database/connection.php');
    require_once('../database/queries/classes.php');
    require_once('template/common.php');
    require_once('template/classes.php');

    $db = getDatabaseConnection();
    $categories = getCategories($db);
    $trainers = getTrainers($db);
    $classes = getAllClasses($db);

    foreach ($classes as &$class) {
        $next = getNextClass($db, $class['class_name']);
        $class['next_slot'] = $next;
    }

    start_html('Classes', 'classes');
    output_classes($categories, $trainers, $classes);
    end_html();
?>