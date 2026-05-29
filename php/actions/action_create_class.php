<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../../database/queries/instance.class.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'invalid_method', 'message' => 'Something went wrong. Please try again.']);
        exit;
    }

    if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
        echo json_encode(['success' => false, 'error' => 'unauthorized', 'message' => 'You do not have permission to do this.']);
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'invalid_csrf', 'message' => 'Session expired. Please refresh the page and try again.']);
        exit;
    }

    $classId = $_POST['class_id'] ?? '';
    $isEdit = $classId !== '';

    $trainerId = $_POST['trainer_id'] ?? '';

    $name = trim($_POST['name'] ?? '');
    if (!preg_match("/^[\p{L}\p{N}\s'\-\(\)&!]+$/u", $name)) {
        echo json_encode(['success' => false, 'error' => 'invalid_name', 'message' => 'Class name can only contain letters, numbers, spaces, and basic punctuation.']);
        exit;
    }
    $name = ucwords(strtolower($name));

    $summary = trim($_POST['summary'] ?? '');
    if ($summary === '') {
        echo json_encode(['success' => false, 'error' => 'invalid_summary', 'message' => 'Please provide a summary.']);
        exit;
    }

    $description = trim($_POST['description'] ?? '');

    $capacity = (int) ($_POST['capacity'] ?? 0);
    if ($capacity <= 0) {
        echo json_encode(['success' => false, 'error' => 'invalid_capacity', 'message' => 'Capacity must be a positive number.']);
        exit;
    }

    $duration = (int) ($_POST['duration'] ?? 0);
    if ($duration <= 0) {
        echo json_encode(['success' => false, 'error' => 'invalid_duration', 'message' => 'Duration must be a positive number.']);
        exit;
    }

    $validDifficulties = ['beginner', 'intermediate', 'advanced'];
    $difficulty = $_POST['difficulty'] ?? '';
    if (!in_array($difficulty, $validDifficulties)) {
        echo json_encode(['success' => false, 'error' => 'invalid_difficulty', 'message' => 'Please select a valid difficulty level.']);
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
            $stmt = ClassInstance::getMaxEnrolledByInstance($db, $classId);
            $maxEnrolled = (int) ($stmt['max_enrolled'] ?? 0);
            if ($capacity < $maxEnrolled) {
                echo json_encode(['success' => false, 'error' => 'capacity_too_low', 'enrolled' => $maxEnrolled, 'message' => "Cannot reduce capacity — {$maxEnrolled} member(s) are already enrolled in a session of this class."]);
                exit;
            }
        }

        if ($isEdit) {
            ClassModel::update($db, $classId, $fields);

            ClassInstance::updateCapacity($db, $classId, $capacity);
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

        $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $newSlots = [];
        foreach ($schedules as $slot) {
            $weekday = $slot['weekday'] ?? '';
            $startTime = $slot['start_time'] ?? '';
            if (!in_array($weekday, $validDays) || !preg_match('/^\d{2}:\d{2}$/', $startTime)) continue;
            $newSlots[] = $weekday . '|' . $startTime;
        }
        $newSlots = array_values(array_unique($newSlots));

        if ($isEdit) {
            $oldRaw = ClassSchedule::getRawByClass($db, $classId);
            $oldSlots = array_values(array_unique(array_map(fn($r) => $r['weekday'] . '|' . $r['start_time'], $oldRaw)));

            $toRemove = array_diff($oldSlots, $newSlots);
            $toAdd = array_diff($newSlots, $oldSlots);

            foreach ($toRemove as $slot) {
                [$weekday, $startTime] = explode('|', $slot);
                ClassInstance::deleteFutureBySlot($db, $classId, $weekday, $startTime);
                ClassSchedule::deleteSlot($db, $classId, $weekday, $startTime);
            }

            foreach ($toAdd as $slot) {
                [$weekday, $startTime] = explode('|', $slot);
                ClassSchedule::addSlot($db, $classId, $weekday, $startTime);
            }
        } else {
            foreach ($newSlots as $slot) {
                [$weekday, $startTime] = explode('|', $slot);
                ClassSchedule::addSlot($db, $classId, $weekday, $startTime);
            }
        }

        $validCategoryNames = array_map(fn($category) => $category->name, Category::getAll($db));
        $categories = array_filter($categories, fn($category) => in_array($category, $validCategoryNames));

        Category::deleteByClass($db, $classId);
        foreach ($categories as $cat) {
            Category::addToClass($db, $classId, $cat);
        }

        ClassInstance::generateForAll($db);

        echo json_encode(['success' => true, 'class_id' => $classId]);
    } catch (PDOException $e) {
        $isNameTaken = str_contains($e->getMessage(), 'classes.name');
        echo json_encode(['success' => false, 'error' => $isNameTaken ? 'name_taken' : 'db_error', 'message' => $isNameTaken ? 'A class with that name already exists.' : 'A database error occurred. Please try again.']);
    }
    exit;
?>
