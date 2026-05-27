<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/review.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../template/class.tpl.php');
    require_once('../utils/json.php');
    
    if (!isset($_SESSION['user_id'])) {
        jsonResponse([
            'success' => false,
            'error' => 'unauthorized'
        ], 401);
    }

    switch ($_SERVER['REQUEST_METHOD']) {
        case 'POST':
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf'
                ], 403);
                break;
            }

            $action = $_POST['post_action'] ?? '';

            switch ($action) {
                case 'create':
                    $classId = trim($_POST['class_id'] ?? '');
                    $rating = (int) ($_POST['rating'] ?? 0);
                    $comment = trim($_POST['comment'] ?? '');

                    if (!$classId || $rating < 1 || $rating > 5 || $comment === '') {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_input'
                        ], 400);
                        break;
                    }

                    $db = getDatabaseConnection();
                    Review::add($db, $classId, $_SESSION['user_id'], $rating, $comment);

                    jsonResponse([
                        'success' => true
                    ]);
                    break;
                
                case 'delete':
                    if (!($_SESSION['is_admin'] ?? false)) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'unauthorized'
                        ], 403);
                    }

                    $reviewId = (int) ($_POST['review_id'] ?? 0);

                    if (!$reviewId) {
                        jsonResponse([
                            'success' => false,
                            'error' => 'invalid_input'
                        ], 400);
                    }

                    $db = getDatabaseConnection();
                    Review::delete($db, $reviewId);

                    jsonResponse([
                        'success' => true
                    ]);
                    break;
                
                default:
                    jsonResponse([
                        'success' => false,
                        'error' => 'invalid_action'
                    ], 400);
                    break;
            }
            break;

        case 'GET':
            $classId = trim($_GET['class_id'] ?? '');
            if (!$classId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input'
                ], 400);
                break;
            }

            $db = getDatabaseConnection();
            $uid = $_SESSION['user_id'];
            $isAdmin = $_SESSION['is_admin'] ?? false;

            $class = ClassModel::getById($db, $classId);
            if (!$class) {
                jsonResponse([
                    'success' => false,
                    'error' => 'class_not_found'
                ], 404);
                break;
            }

            $isOwnTrainer = !$isAdmin && $class->trainer_id === $uid;
            $reviews = Review::getByClass($db, $classId);
            $userReview = (!$isAdmin && !$isOwnTrainer) ? Review::getUserReview($db, $classId, $uid) : null;
            $canReview = !$isAdmin && !$isOwnTrainer && !$userReview;

            ob_start();
            output_class_reviews($class, $reviews, $userReview, $canReview, $isAdmin);
            $html = ob_get_clean();

            jsonResponse([
                'success' => true,
                'data' => [
                    'html' => $html
                ]
            ]);
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed'
            ], 405);
            break;
    }
?>
