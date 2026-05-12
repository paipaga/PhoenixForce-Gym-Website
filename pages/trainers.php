<?php
    require_once('../database/connection.php');
    require_once('../database/queries/classes.php');
    require_once('template/common.php');
    require_once('template/classes.php');
    require_once('template/trainers.php');
    
    $db = getDatabaseConnection();
    $trainers = getTrainers($db);
    $categories = getCategories($db);

    start_html('Trainers', 'trainers');
    output_trainers($trainers);
    end_html();
?>