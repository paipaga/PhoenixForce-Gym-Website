<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/equipment.class.php');
    require_once('../utils/images.php');
    require_once('../template/equipment.tpl.php');

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401); exit;
    }

    $id = (int) ($_GET['id'] ?? 0);
    if (!$id) { 
        http_response_code(400); 
        exit; 
    }

    $db = getDatabaseConnection();
    $item = Equipment::getById($db, $id);

    if (!$item) { 
        http_response_code(404); 
        exit; 
    }

    $isAdmin = $_SESSION['is_admin'] ?? false;
    output_equipment_card($item, $isAdmin);
?>
