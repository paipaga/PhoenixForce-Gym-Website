<?php
    require_once('../database/connection.php');
    require_once('../database/queries/class.class.php');
    require_once('template/common.php');
    require_once('template/class.php');

    $db = getDatabaseConnection();
    ClassInstance::generateForAll($db);

    $class = ClassModel::getById($db, $_GET['class_id'] ?? '', $_SESSION['user_id'] ?? null);
    
    if (!$class) {
        header('Location: classes.php');
        exit;
    }

    start_html($class->name, 'classes');
    output_class($class);
    end_html();
?>
