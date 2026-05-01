<?php 
    function getAvatar($username, $depth = '../') {
        $path = $depth . 'database/images/avatars/' . $username . '.jpg';
        return file_exists($path) ? $path : $depth . 'database/images/default/user.jpg';
    }
?>