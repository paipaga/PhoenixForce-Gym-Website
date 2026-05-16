<?php
    require_once('../database/connection.php');
    require_once('../database/queries/class.class.php');
    require_once('../database/queries/trainer.class.php');
    require_once('../database/queries/schedule.class.php');
    require_once('template/common.php');
    require_once('template/create_class.php');

    $db = getDatabaseConnection();

    if (!isset($_SESSION['user_id']) || !($_SESSION['is_admin'] ?? false)) {
        header('Location: classes.php');
        exit;
    }

    $trainers = Trainer::getAll($db);
    $class = null;
    $schedules = [];

    if (isset($_GET['class_id'])) {
        $class = ClassModel::getById($db, $_GET['class_id']);
        if (!$class) {
            header('Location: classes.php');
            exit;
        }
        $schedules = ClassSchedule::getRawByClass($db, $class->id);
    }

    $title = $class ? 'Edit ' . $class->name : 'Create Class';
    start_html($title, 'classes');
    output_create_class($trainers, $class, $schedules);
    end_html();
?>
