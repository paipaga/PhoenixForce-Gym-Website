<?php
    require_once('../database/connection.php');
    require_once('template/common.php');
    require_once('template/register.php');

    if (isset($_SESSION['user_id']) && !$_SESSION['is_admin']) {
        header('Location: classes.php');
        exit;
    }

    start_html('Create an Account', 'register');
    output_register();
    end_html();
?>