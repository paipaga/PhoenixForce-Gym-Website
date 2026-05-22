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

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf']);
        exit;
    }

    $classId = $_POST['class_id'] ?? '';
    $isEdit = $classId !== '';

    $trainerId = $_POST['trainer_id'] ?? '';

    $name = trim($_POST['name'] ?? '');
    if (!preg_match("/^[\p{L}\p{N}\s'\-\(\)&!]+$/u", $name)) {
        echo json_encode(['success' => false, 'error' => 'invalid_name']);
        exit;
    }
    $name = ucwords(strtolower($name)); // Capitalize the words

    $summary = trim($_POST['summary'] ?? '');
    if ($summary === '') {
        echo json_encode(['success' => false, 'error' => 'invalid_summary']);
        exit;
    }

    $description = trim($_POST['description'] ?? '');

    $capacity = (int) ($_POST['capacity'] ?? 0);
    if ($capacity <= 0) {
        echo json_encode(['success' => false, 'error' => 'invalid_capacity']);
        exit;
    }

    $duration = (int) ($_POST['duration'] ?? 0);
    if ($duration <= 0) {
        echo json_encode(['success' => false, 'error' => 'invalid_duration']);
        exit;
    }

    $validDifficulties = ['beginner', 'intermediate', 'advanced'];
    $difficulty = $_POST['difficulty'] ?? '';
    if (!in_array($difficulty, $validDifficulties)) {
        echo json_encode(['success' => false, 'error' => 'invalid_difficulty']);
        exit;
    }

    $schedules = $_POST['schedules'] ?? [];
    $categories = $_POST['categories'] ?? [];

    try {
        $db = getDatabaseConnection();

        $fields = [
            'name' => $name,
            'trainer_id' => $trainerId,
            'capacity' => $capacity,
            'duration' => $duration,
            'difficulty' => $difficulty,
            'summary' => $summary,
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
            ClassSchedule::deleteByClass($db, $classId);
        }

        $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        foreach ($schedules as $slot) {
            $weekday = $slot['weekday'] ?? '';
            $startTime = $slot['start_time'] ?? '';
            if (!in_array($weekday, $validDays) || !preg_match('/^\d{2}:\d{2}$/', $startTime)) continue;
            ClassSchedule::addSlot($db, $classId, $weekday, $startTime);
        }

        $validCategoryNames = array_map(fn($c) => $c->name, Category::getAll($db));
        $categories = array_filter($categories, fn($c) => in_array($c, $validCategoryNames));

        Category::deleteByClass($db, $classId);
        foreach ($categories as $cat) {
            Category::addToClass($db, $classId, $cat);
        }

        ClassInstance::generateForAll($db);

        echo json_encode(['success' => true, 'class_id' => $classId]);
    } catch (PDOException $e) {
        $error = str_contains($e->getMessage(), 'classes.name') ? 'name_taken' : 'db_error';
        echo json_encode(['success' => false, 'error' => $error]);
    }
    exit;
?>
