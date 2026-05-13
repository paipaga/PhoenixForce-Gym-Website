<?php
    function getAvatar($user_id, $depth = '../') {
        $path = $depth . 'database/images/users/' . $user_id . '.jpg';
        return file_exists($path) ? $path : $depth . 'database/images/default/user.jpg';
    }
?>