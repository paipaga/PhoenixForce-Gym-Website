<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/equipment.class.php');
    require_once('../utils/images.php');
    require_once('../template/equipment.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']);
        exit;
    }

    $zoneId   = (int) ($_POST['zone_id'] ?? 0);
    $name     = trim($_POST['name'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $quantity = (int) ($_POST['quantity'] ?? 1);

    if (!$zoneId || !$name || $quantity < 0) {
        echo json_encode(['success' => false, 'error' => 'invalid']);
        exit;
    }

    $db = getDatabaseConnection();

    $id = Equipment::add($db, [
        'zone_id'     => $zoneId,
        'name'        => $name,
        'description' => $desc,
        'quantity'    => $quantity,
    ]);

    if (isset($_FILES['equipic']) && $_FILES['equipic']['error'] === 0) {
        $tmp = $_FILES['equipic']['tmp_name'];
        $img = imagecreatefromstring(file_get_contents($tmp));
        if ($img) {
            $basePath = '../../database/images/equipment/';
            imagejpeg($img, $basePath . $id . '.jpg');
            imagedestroy($img);
        }
    }

    $item = Equipment::getById($db, $id);

    ob_start();
    output_equipment_card($item, true);
    $html = ob_get_clean();

    echo json_encode(['success' => true, 'html' => $html]);
    exit;
?>
