<?php
    function getAvatar($user_id, $depth = '../../') {
        $path = $depth . 'database/images/users/' . $user_id . '.jpg';
        return file_exists($path) ? $path : $depth . 'database/images/default/user.jpg';
    }

    function getClassImage($class_id, $depth = '../../') {
        $path = $depth . 'database/images/classes/' . $class_id . '.jpg';
        return file_exists($path) ? $path : $depth . 'database/images/default/logo.jpg';
    }
?>