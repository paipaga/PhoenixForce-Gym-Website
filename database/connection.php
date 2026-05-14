<?php
    if (session_status() === PHP_SESSION_NONE) session_start();
    date_default_timezone_set('Europe/Lisbon');

    function getDatabaseConnection(): PDO {
        try {
            $db = new PDO('sqlite:' . __DIR__ . '/database.db');
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $db;
        } catch (PDOException $e) {
            http_response_code(500);
            die('Database connection failed.');
        }
    }

?>