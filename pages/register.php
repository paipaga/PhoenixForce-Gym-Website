<?php
    require_once('../database/connection.php');
    require_once('template/common.php');
    require_once('template/register.php');

    start_html('Create an Account', 'register');
    output_register();
    end_html();
?>