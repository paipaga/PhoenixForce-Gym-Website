<?php
    require_once('../database/connection.php');
    require_once('../database/queries/class.class.php');
    require_once('../database/queries/trainer.class.php');
    require_once('../database/queries/category.class.php');
    require_once('template/common.php');
    require_once('template/classes.php');

    $db = getDatabaseConnection();
    Schedule::generateForAll($db);

    $categories = Category::getAll($db);
    $trainers = Trainer::getAll($db);
    $classes = ClassModel::getAll($db, [
        'category' => $_GET['category'] ?? 'all',
        'trainer'  => $_GET['trainer']  ?? 'all',
        'day'      => $_GET['day']      ?? 'all',
        'time'     => $_GET['time']     ?? 'all',
    ]);

    foreach ($classes as $class) {
        $class->nextSlot = ClassInstance::getNext($db, $class->id);
    }

    start_html('Classes', 'classes');
    output_classes($categories, $trainers, $classes);
    end_html();
?>
