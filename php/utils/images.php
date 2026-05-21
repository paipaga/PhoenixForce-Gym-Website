<?php
    function getAvatar($user_id, $depth = '../../') {
        $path = $depth . 'database/images/users/' . $user_id . '.jpg';
        return file_exists($path) ? $path : $depth . 'database/images/default/user.jpg';
    }

    function getClassImage($class_id, $depth = '../../') {
        $path = $depth . 'database/images/classes/' . $class_id . '.jpg';
        return file_exists($path) ? $path : $depth . 'database/images/default/logo.jpg';
    }

    function getEquipmentImage($equipment_id, $depth = '../../') {
        foreach (['jpg', 'png', 'avif'] as $ext) {
            $path = $depth . 'database/images/equipment/' . $equipment_id . '.' . $ext;
            if (file_exists($path)) return $path;
        }
        return null;
    }
?>