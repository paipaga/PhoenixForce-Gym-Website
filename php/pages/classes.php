<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../template/common.tpl.php');
    require_once('../template/classes.tpl.php');

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $db = getDatabaseConnection();
    ClassInstance::generateForAll($db);

    $categories = Category::getAll($db);
    $trainers = Trainer::getAll($db);
    $classes = ClassModel::getAll($db, [
        'category' => $_GET['category'] ?? 'all',
        'trainer' => $_GET['trainer'] ?? 'all',
        'day' => $_GET['day'] ?? 'all',
        'time' => $_GET['time'] ?? 'all',
    ]);

    $isAdmin = $_SESSION['is_admin'] ?? 0;
    $filterTrainer = $_GET['trainer'] ?? 'all';
    $filterCategory = $_GET['category'] ?? 'all';
    $filterDay = $_GET['day'] ?? 'all';
    $filterTime = $_GET['time'] ?? 'all';

    start_html('Classes', 'classes');
    output_classes($categories, $trainers, $classes, $db, $isAdmin, $filterTrainer, $filterCategory, $filterDay, $filterTime);
    end_html();
?>
