<?php require_once('../utils/images.php'); ?>

<?php function output_members($users, $isAdmin) { ?>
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

        <?php output_members_grid($users, $isAdmin); ?>
    </main>
<?php } ?>

<?php function output_members_grid($users, $isAdmin) { ?>
    <section class="card-grid">
        <?php foreach ($users as $user) { ?>
            <?php output_member_card($user, $isAdmin); ?>
        <?php } ?>
        <?php if ($isAdmin) { ?>
            <a href="register.php" class="info-box add-card">
                <div class="add-circle">
                    <i class="ti ti-plus"></i>
                </div>
                <h2>Add Member</h2>
            </a>
        <?php } ?>
    </section>
<?php } ?>

<?php function output_member_card($user, $isAdmin = false) { ?>
    <section class="info-box">
        <?php if ($isAdmin && $user->isAdmin) { ?>
            <i class="ti ti-crown admin-crown"></i>
        <?php } ?>
        <a href="profile.php?user_id=<?= urlencode($user->id) ?>">
            <img src="<?= getAvatar($user->id) ?>" alt="<?= htmlspecialchars($user->name) ?>">
        </a>
        <h2><?= htmlspecialchars($user->name) ?></h2>
        <?php if ($user instanceof Trainer) { ?>
            <p class="role">Trainer</p>
            <p class="description"><?= htmlspecialchars($user->bio) ?></p>
        <?php } ?>
    </section>
<?php } ?>
