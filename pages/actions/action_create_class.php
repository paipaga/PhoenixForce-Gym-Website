<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/category.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method']);
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized']);
        exit;
    }

    $classId     = $_POST['class_id']    ?? '';
    $name        = trim($_POST['name']   ?? '');
    $trainerId   = $_POST['trainer_id']  ?? '';
    $capacity    = (int) ($_POST['capacity']  ?? 0);
    $duration    = (int) ($_POST['duration']  ?? 0);
    $difficulty  = $_POST['difficulty']  ?? '';
    $summary     = trim($_POST['summary']     ?? '');
    $description = trim($_POST['description'] ?? '');
    $schedules   = $_POST['schedules']   ?? [];
    $categories  = $_POST['categories']  ?? [];

    $validDifficulties = ['beginner', 'intermediate', 'advanced'];
    if (!$name || !$trainerId || $capacity <= 0 || $duration <= 0
            || !in_array($difficulty, $validDifficulties) || !$summary) {
        echo json_encode(['success' => false, 'error' => 'invalid']);
        exit;
    }

    $isEdit = $classId !== '';

    if ($isEdit && !$classId) {
        echo json_encode(['success' => false, 'error' => 'invalid']);
        exit;
    }

    try {
        $db = getDatabaseConnection();

        $fields = [
            'name'        => $name,
            'trainer_id'  => $trainerId,
            'capacity'    => $capacity,
            'duration'    => $duration,
            'difficulty'  => $difficulty,
            'summary'     => $summary,
            'description' => $description,
        ];

        if ($isEdit) {
            ClassModel::update($db, $classId, $fields);
        } else {
            $classId = ClassModel::add($db, $fields);
        }

        if (isset($_FILES['classpic']) && $_FILES['classpic']['error'] === 0) {
            $tmp = $_FILES['classpic']['tmp_name'];
            $img = @imagecreatefromjpeg($tmp)
                ?: @imagecreatefrompng($tmp)
                ?: @imagecreatefromgif($tmp);
            if ($img) {
                $basePath = '../../database/images/classes/';
                if (!is_dir($basePath)) mkdir($basePath, 0777, true);
                imagejpeg($img, $basePath . $classId . '.jpg');
            }
        }

        if ($isEdit) {
            $db->prepare('DELETE FROM class_schedule WHERE class_id = ?')->execute([$classId]);
        }

        $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $stmt = $db->prepare('INSERT INTO class_schedule (class_id, weekday, start_time) VALUES (?, ?, ?)');
        foreach ($schedules as $slot) {
            $weekday   = $slot['weekday']    ?? '';
            $startTime = $slot['start_time'] ?? '';
            if (!in_array($weekday, $validDays) || !$startTime) continue;
            $stmt->execute([$classId, $weekday, $startTime]);
        }

        $validCategoryNames = array_map(fn($c) => $c->name, Category::getAll($db));
        $categories = array_filter($categories, fn($c) => in_array($c, $validCategoryNames));
        $db->prepare('DELETE FROM class_categories WHERE class_id = ?')->execute([$classId]);
        $catStmt = $db->prepare('INSERT INTO class_categories (class_id, category_name) VALUES (?, ?)');
        foreach ($categories as $cat) {
            $catStmt->execute([$classId, $cat]);
        }

        ClassInstance::generateForAll($db);

        echo json_encode(['success' => true, 'class_id' => $classId]);
    } catch (PDOException $e) {
        $error = str_contains($e->getMessage(), 'classes.name') ? 'name_taken' : 'db_error';
        echo json_encode(['success' => false, 'error' => $error]);
    }
    exit;
?>
