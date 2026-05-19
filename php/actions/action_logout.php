<?php
    require_once('../../database/connection.php');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../pages/main.php');
        exit;
    }
    
    session_destroy();
    
    header('Location: ' . $_SERVER['HTTP_REFERER']);
?>