<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../../database/queries/instance.class.php');
    require_once('../template/classes.tpl.php');
    require_once('../utils/json.php');

    if (!isset($_SESSION['user_id'])) {
        jsonResponse([
            'success' => false,
            'error' => 'unauthorized',
            'message' => 'You must be logged in to do this.',
        ], 401);
    }

    $method = $_POST['_method'] ?? $_SERVER['REQUEST_METHOD'];

    switch ($method) {

        case 'POST':
        case 'PUT':
            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            $trainerId = $_POST['trainer_id'] ?? '';

            $name = trim($_POST['name'] ?? '');
            if (!preg_match("/^[\p{L}\p{N}\s'\-\(\)&!]+$/u", $name)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_name',
                    'message' => 'Class name can only contain letters, numbers, spaces, and basic punctuation.',
                ], 400);
                break;
            }
            $name = ucwords(strtolower($name));

            $summary = trim($_POST['summary'] ?? '');
            if ($summary === '') {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_summary',
                    'message' => 'Please provide a summary.',
                ], 400);
                break;
            }

            $description = trim($_POST['description'] ?? '');

            $capacity = (int) ($_POST['capacity'] ?? 0);
            if ($capacity <= 0) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_capacity',
                    'message' => 'Capacity must be a positive number.',
                ], 400);
                break;
            }

            $duration = (int) ($_POST['duration'] ?? 0);
            if ($duration <= 0) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_duration',
                    'message' => 'Duration must be a positive number.',
                ], 400);
                break;
            }

            $validDifficulties = ['beginner', 'intermediate', 'advanced'];
            $difficulty = $_POST['difficulty'] ?? '';
            if (!in_array($difficulty, $validDifficulties)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_difficulty',
                    'message' => 'Please select a valid difficulty level.',
                ], 400);
                break;
            }

            $schedules = $_POST['schedules'] ?? [];
            $categories = $_POST['categories'] ?? [];

            $fields = [
                'name' => $name,
                'trainer_id' => $trainerId,
                'capacity' => $capacity,
                'duration' => $duration,
                'difficulty' => $difficulty,
                'summary' => $summary,
                'description' => $description,
            ];

            try {
                $db = getDatabaseConnection();

                if ($method === 'PUT') {
                    $classId = $_POST['class_id'] ?? '';
                    if (!$classId) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_input',
                            'message' => 'Missing class id.',
                        ], 400);
                        break;
                    }

                    $maxEnrolled = (int) (ClassInstance::getMaxEnrolledByInstance($db, $classId)['max_enrolled'] ?? 0);
                    if ($capacity < $maxEnrolled) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'capacity_too_low',
                            'enrolled' => $maxEnrolled,
                            'message' => "Cannot reduce capacity - {$maxEnrolled} member(s) are already enrolled in a session of this class.",
                        ], 409);
                        break;
                    }

                    if (ClassModel::isUserEnrolledInFuture($db, $trainerId, $classId)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'trainer_enrolled',
                            'message' => 'The selected trainer is enrolled in a future session of this class and cannot be assigned as its trainer.',
                        ], 409);
                        break;
                    }

                    $currentClass = ClassModel::getById($db, $classId);
                    $trainerChanged = ($trainerId !== $currentClass->trainer_id);

                    $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                    $newSlots = [];
                    foreach ($schedules as $slot) {
                        $weekday = $slot['weekday'] ?? '';
                        $startTime = $slot['start_time'] ?? '';
                        if (!in_array($weekday, $validDays) || !preg_match('/^\d{2}:\d{2}$/', $startTime)) continue;
                        $newSlots[] = $weekday . '|' . $startTime;
                    }
                    $newSlots = array_values(array_unique($newSlots));

                    $oldRaw = ClassSchedule::getRawByClass($db, $classId);
                    $oldSlots = array_values(array_unique(array_map(fn($r) => $r['weekday'] . '|' . $r['start_time'], $oldRaw)));

                    $addedSlots = array_values(array_diff($newSlots, $oldSlots));
                    $removedSlots = array_values(array_diff($oldSlots, $newSlots));

                    $slotsForConflict = $trainerChanged ? $newSlots : $addedSlots;
                    $slotObjects = array_map(fn($s) => ['weekday' => explode('|', $s)[0], 'start_time' => explode('|', $s)[1]], $slotsForConflict);

                    if (!empty($slotObjects) && Trainer::hasScheduleConflict($db, $trainerId, $classId, $slotObjects, $duration)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'trainer_schedule_conflict',
                            'message' => 'The selected trainer already has another class scheduled at one of these time slots.',
                        ], 409);
                        break;
                    }

                    ClassModel::update($db, $classId, $fields);
                    ClassInstance::updateCapacity($db, $classId, $capacity);
                    ClassInstance::updateTrainer($db, $classId, $trainerId);

                    foreach ($removedSlots as $slot) {
                        [$weekday, $startTime] = explode('|', $slot);
                        ClassInstance::deleteFutureBySlot($db, $classId, $weekday, $startTime);
                        ClassSchedule::deleteSlot($db, $classId, $weekday, $startTime);
                    }
                    foreach ($addedSlots as $slot) {
                        [$weekday, $startTime] = explode('|', $slot);
                        ClassSchedule::addSlot($db, $classId, $weekday, $startTime);
                    }

                } else {
                    $validDaysPost = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                    $parsedPostSlots = [];
                    $seenPostSlots = [];
                    foreach ($schedules as $s) {
                        $wd = $s['weekday'] ?? '';
                        $st = $s['start_time'] ?? '';
                        if (!in_array($wd, $validDaysPost) || !preg_match('/^\d{2}:\d{2}$/', $st)) continue;
                        $key = $wd . '|' . $st;
                        if (!isset($seenPostSlots[$key])) {
                            $seenPostSlots[$key] = true;
                            $parsedPostSlots[] = ['weekday' => $wd, 'start_time' => $st];
                        }
                    }

                    if (!empty($parsedPostSlots) && Trainer::hasScheduleConflict($db, $trainerId, '', $parsedPostSlots, $duration)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'trainer_schedule_conflict',
                            'message' => 'The selected trainer already has another class scheduled at one of these time slots.',
                        ], 409);
                        break;
                    }

                    $classId = ClassModel::add($db, $fields);

                    $validDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                    $newSlots = [];
                    foreach ($schedules as $slot) {
                        $weekday = $slot['weekday'] ?? '';
                        $startTime = $slot['start_time'] ?? '';
                        if (!in_array($weekday, $validDays) || !preg_match('/^\d{2}:\d{2}$/', $startTime)) continue;
                        $newSlots[] = $weekday . '|' . $startTime;
                    }
                    foreach (array_values(array_unique($newSlots)) as $slot) {
                        [$weekday, $startTime] = explode('|', $slot);
                        ClassSchedule::addSlot($db, $classId, $weekday, $startTime);
                    }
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

                $validCategoryNames = array_map(fn($c) => $c->name, Category::getAll($db));
                $categories = array_filter($categories, fn($c) => in_array($c, $validCategoryNames));

                Category::deleteByClass($db, $classId);
                foreach ($categories as $cat) {
                    Category::addToClass($db, $classId, $cat);
                }

                ClassInstance::generateForAll($db);

                jsonResponse([
                    'success' => true,
                    'class_id' => $classId
                ]);

            } catch (PDOException $e) {
                $isNameTaken = str_contains($e->getMessage(), 'classes.name');
                jsonResponse([
                    'success' => false,
                    'error' => $isNameTaken ? 'name_taken' : 'db_error',
                    'message' => $isNameTaken ? 'A class with that name already exists.' : 'A database error occurred. Please try again.',
                ], $isNameTaken ? 409 : 500);
            }
            break;

        case 'DELETE':
            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You do not have permission to do this.',
                ], 403);
                break;
            }

            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            $classId = $_POST['class_id'] ?? '';
            if (!$classId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'not_found',
                    'message' => 'The item could not be found.',
                ], 404);
                break;
            }

            try {
                $db = getDatabaseConnection();
                ClassModel::delete($db, $classId);

                foreach (['jpg', 'png', 'avif'] as $ext) {
                    $imgPath = __DIR__ . '/../../database/images/classes/' . $classId . '.' . $ext;
                    if (file_exists($imgPath)) unlink($imgPath);
                }

                jsonResponse([
                    'success' => true,
                    'redirect' => 'classes.php'
                ]);

            } catch (PDOException $e) {
                jsonResponse([
                    'success' => false,
                    'error' => 'db_error',
                    'message' => 'A database error occurred. Please try again.',
                ], 500);
            }
            break;

        case 'GET':
            $db = getDatabaseConnection();

            $filterTrainer = $_GET['trainer'] ?? 'all';
            $filterCategory = $_GET['category'] ?? 'all';
            $filterDay = $_GET['day'] ?? 'all';
            $filterTime = $_GET['time'] ?? 'all';

            $classes = ClassModel::getAll($db, [
                'category' => $filterCategory,
                'trainer' => $filterTrainer,
                'day' => $filterDay,
                'time' => $filterTime,
            ]);

            $isAdmin = $_SESSION['is_admin'] ?? 0;

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                header('Content-Type: text/html');
                output_cards($classes, $db, $isAdmin, $filterTrainer, $filterCategory, $filterDay, $filterTime);

            } else {
                jsonResponse([
                    'success' => true,
                    'data' => array_map(fn($class) => [
                        'id' => $class->id,
                        'name' => $class->name,
                        'trainer_id' => $class->trainer_id,
                        'duration' => $class->duration,
                        'capacity' => $class->capacity,
                        'description_short' => $class->descriptionShort,
                        'description_long' => $class->descriptionLong,
                        'difficulty' => $class->difficulty,
                    ], $classes),
                ]);
            }
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed',
                'message' => 'Something went wrong. Please try again.',
            ], 405);
            break;
    }
?>
