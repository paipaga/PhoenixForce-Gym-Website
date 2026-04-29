<?php
    require_once('../../database/connection.php');
    session_destroy();
    
    header('Location: ' . $_SERVER['HTTP_REFERER']);
?>