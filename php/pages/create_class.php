<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/class.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../../database/queries/schedule.class.php');
    require_once('../../database/queries/category.class.php');
    require_once('../template/common.tpl.php');
    require_once('../template/create_class.tpl.php');

    $db = getDatabaseConnection();

    if (!isset($_SESSION['user_id']) || !($_SESSION['is_admin'] ?? false)) {
        header('Location: main.php');
        exit;
    }

    $trainers = Trainer::getAll($db);
    $allCategories = Category::getAll($db);

    $class = null;
    $schedules = [];
    $classCategories = [];
    $defaultTrainerId = '';

    if (isset($_GET['class_id'])) {
        $class = ClassModel::getById($db, $_GET['class_id']);

        if (!$class) {
            header('Location: main.php');
            exit;
        }

        $schedules = ClassSchedule::getRawByClass($db, $class->id);
        $classCategories = array_map(fn($c) => $c->name, Category::getByClass($db, $class->id));
    } else {
        if (isset($_GET['trainer']) && $_GET['trainer'] !== 'all') {
            $defaultTrainerId = $_GET['trainer'];
        }

        if (isset($_GET['category']) && $_GET['category'] !== 'all') {
            $classCategories = [$_GET['category']];
        }

        $defaultDay = (isset($_GET['day']) && $_GET['day'] !== 'all') ? $_GET['day'] : 'monday';
        $timeMap = ['morning' => '06:00', 'afternoon' => '12:00', 'evening' => '18:00'];
        $defaultTime = $timeMap[$_GET['time'] ?? ''] ?? '09:00';
        $schedules = [['weekday' => $defaultDay, 'start_time' => $defaultTime]];
    }

    $title = $class ? 'Edit ' . $class->name : 'Create Class';
    start_html($title, 'classes');
    output_create_class($trainers, $allCategories, $class, $schedules, $classCategories, $defaultTrainerId);
    end_html();
?>
