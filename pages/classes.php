<?php
    require_once('../database/connection.php');
    require_once('../database/queries/classes.php');
    require_once('template/common.php');
    require_once('template/classes.php');

    $db = getDatabaseConnection();
    generateInstances($db);

    $categories = getCategories($db);
    $trainers = getTrainers($db);
    $classes = getAllClasses($db, [
        'category' => $_GET['category'] ?? 'all',
        'trainer'  => $_GET['trainer']  ?? 'all',
        'day'      => $_GET['day']      ?? 'all',
        'time'     => $_GET['time']     ?? 'all',
    ]);

    foreach ($classes as &$class) {
        $class['next_slot'] = getNextInstance($db, $class['class_name']);
    }

    start_html('Classes', 'classes');
    output_classes($categories, $trainers, $classes);
    end_html();
?>