<?php
    require_once('../../database/connection.php');
    require_once('../template/common.tpl.php');
    require_once('../template/login.tpl.php');

    if (isset($_SESSION['user_id'])) {
        header('Location: main.php');
        exit;
    }

    start_html('Login', 'login');
    output_login();
    end_html();
?>