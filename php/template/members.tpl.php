<?php require_once('../utils/images.php'); ?>

<?php function output_members($users, $isAdmin, $deleted_users) { ?>
    <main>
        <header>
            <?php if ($isAdmin) { ?>
                <h1>Members</h1>
                <p>All registered members of the gym.</p>
            <?php } else { ?>
                <h1>Check out our Trainers</h1>
                <p>They are here to help you to achieve success!</p>
            <?php } ?>
        </header>

        <?php output_members_grid($users, $isAdmin, $deleted_users); ?>
    </main>
<?php } ?>

<?php function output_members_grid($users, $isAdmin, $deleted_users) { ?>
    <section class="card-grid">
        <?php foreach ($users as $user) { ?>
            <?php output_member_card($user, $isAdmin); ?>
        <?php } ?>
        <?php if ($isAdmin) { ?>
            <?php foreach ($deleted_users as $user) { ?>
                <?php output_member_card($user, $isAdmin); ?>
            <?php } ?>
            <a href="register.php" class="add-card">
                <div class="circle">
                    <i class="ti ti-plus"></i>
                </div>
                <h2>Create Member</h2>
            </a>
        <?php } ?>
    </section>
<?php } ?>

<?php function output_member_card($user, $isAdmin = false) { ?>
    <a href="profile.php?user_id=<?= urlencode($user->id) ?>" class="user-card <?= ($user->isDeleted() && $isAdmin) ? 'deleted' : '' ?>">
        <?php if ($isAdmin && $user->isAdmin) { ?>
            <i class="ti ti-crown admin-crown"></i>
        <?php } ?>

        <img src="<?= getAvatar($user->id) ?>" alt="<?= htmlspecialchars($user->name) ?>">

        <h2><?= htmlspecialchars($user->name) ?></h2>
        
        <p class="role"><?= $user instanceof Trainer ? 'Trainer' : 'Member' ?></p> 
        <?php if ($user instanceof Trainer) { ?>
            <p class="description"><?= htmlspecialchars($user->bio) ?></p>
        <?php } ?>
    </a>
<?php } ?>
