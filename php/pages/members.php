<?php
    require_once('../../database/connection.php');
    require_once('../../database/queries/user.class.php');
    require_once('../../database/queries/trainer.class.php');
    require_once('../template/common.tpl.php');
    require_once('../template/members.tpl.php');

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $db = getDatabaseConnection();
    $isAdmin = $_SESSION['is_admin'] ?? false;

    $trainers = Trainer::getAll($db);

    if ($isAdmin) {
        $trainerIds = array_map(fn($t) => $t->id, $trainers);
        $all = User::getAll($db);
        $members = array_filter($all, fn($u) => !in_array($u->id, $trainerIds));
        $users = array_merge($trainers, array_values($members));
        $deleted_users = User::getDeleted($db);
    } else {
        $users = $trainers;
    }

    start_html($isAdmin ? 'Members' : 'Trainers', 'members');
    output_members($users, $isAdmin, $deleted_users);
    end_html();
?>
