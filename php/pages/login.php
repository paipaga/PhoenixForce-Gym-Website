<?php
    require_once('../../database/connection.php');
    require_once('../template/common.php');
    require_once('../template/login.php');

    start_html('Login', 'login');
    output_login();
    end_html();
?>