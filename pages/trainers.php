<?php
    require_once('../database/connection.php');
    require_once('../database/queries/trainer.class.php');
    require_once('../database/queries/category.class.php');
    require_once('template/common.php');
    require_once('template/trainers.php');

    $db = getDatabaseConnection();
    $trainers = Trainer::getAll($db);
    $categories = Category::getAll($db);

    start_html('Trainers', 'trainers');
    output_trainers($trainers);
    end_html();
?>
