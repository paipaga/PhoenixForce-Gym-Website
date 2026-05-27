<?php
    require_once('../../database/connection.php');
    require_once('../template/common.tpl.php');
    require_once('../template/register.tpl.php');

    if (isset($_SESSION['user_id']) && !$_SESSION['is_admin']) {
        header('Location: main.php');
        exit;
    }

    $isAdmin = $_SESSION['is_admin'];

    start_html('Create an Account', 'register');
    output_register($isAdmin);
    end_html();
?>