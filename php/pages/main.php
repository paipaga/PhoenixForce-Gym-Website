<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/gym_zone.class.php');
    require_once('../../database/queries/equipment.class.php');
    require_once('../template/common.tpl.php');
    require_once('../template/main.tpl.php');

    $db = getDatabaseConnection();
    $zones = Gym_zone::getAll($db);

    start_html('PhoenixForce', 'main');
    output_main($zones);
    end_html();
?>