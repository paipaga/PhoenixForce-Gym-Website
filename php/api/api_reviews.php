<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/review.class.php');
    require_once('../../database/queries/class.class.php');
    require_once('../template/class.tpl.php');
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
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            $classId = trim($_POST['class_id'] ?? '');
            $rating = (int) ($_POST['rating'] ?? 0);
            $comment = trim($_POST['comment'] ?? '');

            if (!$classId || $rating < 1 || $rating > 5 || $comment === '') {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input',
                    'message' => 'Please fill in all required fields correctly.',
                ], 400);
                break;
            }

            $db = getDatabaseConnection();
            Review::add($db, $classId, $_SESSION['user_id'], $rating, $comment);

            jsonResponse([
                'success' => true
            ]);
            break;

        case 'DELETE':
            if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_csrf',
                    'message' => 'Session expired. Please refresh the page and try again.',
                ], 403);
                break;
            }

            if (!($_SESSION['is_admin'] ?? false)) {
                jsonResponse([
                    'success' => false,
                    'error' => 'unauthorized',
                    'message' => 'You must be logged in to do this.',
                ], 403);
                break;
            }

            $reviewId = (int) ($_POST['review_id'] ?? 0);

            if (!$reviewId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input',
                    'message' => 'Please fill in all required fields correctly.',
                ], 400);
                break;
            }

            $db = getDatabaseConnection();
            Review::delete($db, $reviewId);

            jsonResponse([
                'success' => true
            ]);
            break;

      
        case 'GET':
            $classId = trim($_GET['class_id'] ?? '');
            if (!$classId) {
                jsonResponse([
                    'success' => false,
                    'error' => 'invalid_input',
                    'message' => 'Something went wrong. Please try again.',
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
                    'error' => 'class_not_found',
                    'message' => 'Something went wrong. Please try again.',
                ], 404);
                break;
            }

            $isOwnTrainer = !$isAdmin && $class->trainer_id === $uid;
            $reviews = Review::getByClass($db, $classId);
            $userReview = (!$isAdmin && !$isOwnTrainer) ? Review::getUserReview($db, $classId, $uid) : null;
            $canReview = !$isAdmin && !$isOwnTrainer && !$userReview;

            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
                header('Content-Type: text/html');
                output_class_reviews($class, $reviews, $userReview, $canReview, $isAdmin);

            } else {
                jsonResponse([
                    'success' => true,
                    'data' => [
                        'reviews' => array_map(fn($r) => [
                            'id' => $r->id,
                            'user_id' => $r->userId,
                            'username' => $r->username,
                            'user_name' => $r->userName,
                            'rating' => $r->rating,
                            'comment' => $r->comment,
                            'created_at' => $r->createdAt,
                        ], $reviews),
                        'user_review' => $userReview ? [
                            'id' => $userReview->id,
                            'rating' => $userReview->rating,
                            'comment' => $userReview->comment,
                        ] : null,
                        'can_review' => $canReview,
                    ]
                ]);
            }
            break;

        default:
            jsonResponse([
                'success' => false,
                'error' => 'method_not_allowed',
                'message' => 'Invalid request.',
            ], 405);
            break;
    }
?>
