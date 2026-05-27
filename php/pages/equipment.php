<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/gym_zone.class.php');
    require_once('../../database/queries/equipment.class.php');
    require_once('../template/common.tpl.php');
    require_once('../template/equipment.tpl.php');

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $db = getDatabaseConnection();
    $zones = Gym_zone::getAll($db);
    $isAdmin = $_SESSION['is_admin'] ?? 0;

    start_html('Equipment', 'equipment');
    output_equipment($zones, $db, $isAdmin);
    end_html();
?>
