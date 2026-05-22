<?php
    require_once('../../database/connection.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../pages/main.php');
        exit;
    }

    if (!isset($_SESSION['csrf']) || $_SESSION['csrf'] !== ($_POST['csrf'] ?? '')) {
        header('Location: ../pages/main.php');
        exit;
    }

    session_destroy();
    
    header('Location: ' . $_SERVER['HTTP_REFERER']);
?>