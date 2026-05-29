<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/equipment.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You do not have permission to do this.']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf', 'message' => 'Session expired. Please refresh the page and try again.']);
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    if (!preg_match("/^[\p{L}\p{N}\s'\-\(\)&!]+$/u", $name)) {
        echo json_encode(['success' => false, 'error' => 'invalid_name', 'message' => 'Please fill in all required fields correctly.']);
        exit;
    }

    $desc = trim($_POST['description'] ?? '');
    $quantity = (int) ($_POST['quantity'] ?? 0);

    if (!$id || !$name || $quantity < 0) {
        echo json_encode(['success' => false, 'error' => 'invalid', 'message' => 'Please fill in all required fields correctly.']);
        exit;
    }

    $db   = getDatabaseConnection();
    $item = Equipment::getById($db, $id);

    if (!$item) {
        echo json_encode(['success' => false, 'error' => 'not_found', 'message' => 'Equipment not found.']);
        exit;
    }

    Equipment::update($db, $id, [
        'zone_id' => $item->zone_id,
        'name' => $name,
        'description' => $desc,
        'quantity' => $quantity,
    ]);

    if (isset($_FILES['equipic']) && $_FILES['equipic']['error'] === 0) {
        $tmp = $_FILES['equipic']['tmp_name'];
        $img = @imagecreatefromjpeg($tmp)
            ?: @imagecreatefrompng($tmp)
            ?: @imagecreatefromgif($tmp);
        if ($img) {
            $basePath = '../../database/images/equipment/';
            if (!is_dir($basePath)) mkdir($basePath, 0777, true);
            imagejpeg($img, $basePath . $id . '.jpg');
        }
    }

    echo json_encode(['success' => true]);
    exit;
?>
