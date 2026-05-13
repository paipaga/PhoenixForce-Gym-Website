<?php
    require_once('../database/connection.php');
    require_once('../database/queries/class.class.php');
    require_once('../database/queries/enrollment.class.php');
    require_once('template/common.php');
    require_once('template/class.php');

    $db = getDatabaseConnection();
    Schedule::generateForAll($db);

    $class = ClassModel::getById($db, $_GET['class_id'] ?? '');
    if (!$class) {
        header('Location: classes.php');
        exit;
    }

    $class->schedule = ClassInstance::getByClass($db, $class->id);
    $class->enrolled = isset($_SESSION['user_id']) ? Enrollment::getUserInstanceIds($db, $_SESSION['user_id']) : [];

    start_html($class->name, 'classes');
    output_class($class);
    end_html();
?>
