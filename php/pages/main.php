<?php
    require_once('../../database/connection.php');
    require_once('../template/common.tpl.php');
    require_once('../template/main.tpl.php');
    
    start_html('PhoenixForce', 'main');
    output_main();
    end_html();
?>