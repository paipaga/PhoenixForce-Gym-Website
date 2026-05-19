<?php
    require_once('../../database/connection.php');
    require_once('../template/common.php');
    require_once('../template/main.php');
    
    start_html('PhoenixForce', 'main');
    output_main();
    end_html();
?>