<?php
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    date_default_timezone_set('Europe/Lisbon');

    require_once __DIR__ . '/queries/user.class.php';

    function getDatabaseConnection(): PDO {
        try {
            $db = new PDO('sqlite:' . __DIR__ . '/database.db');
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->exec('PRAGMA foreign_keys = ON');

            return $db;
        } catch (PDOException $e) {
            die('Database connection failed.');
        }
    }

    if (isset($_SESSION['user_id'])) {
        $db = getDatabaseConnection();
        $user = User::getById($db, $_SESSION['user_id']);
        if (!$user) {
            session_destroy();
        } else {
            $_SESSION['is_admin'] = $user->isAdmin;
        }
    }

?>