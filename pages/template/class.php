<?php require_once('helper/images.php'); ?>

<?php function output_class($class, $userId, $db) { ?>
    <main>
        <a href="classes.php" class="return-btn">&larr;</a>

        <section class="class-description">
            <?php output_class_header($class); ?>

            <h1 class="details-h1">Details</h1>
            <?php output_class_details($class); ?>

            <h1 class="trainer-h1">Trainer</h1>
            <?php output_class_trainer($class, $db); ?>

            <h1 class="schedule-h1">Weekly Schedule</h1>
            <?php output_class_schedule($class, $userId, $db); ?>

            <h1 class="about-h1">About this class</h1>
            <?php output_class_about($class); ?>
        </section>
    </main>
<?php } ?>

<?php function output_class_header($class) { ?>
    <header>
        <img src="<?= getClassImage($class->id) ?>" alt="<?= $class->name ?>">
        <h2 class="title"><?= $class->name ?></h2>
    </header>
<?php } ?>

<?php function output_class_details($class) { ?>
    <div class="details">
        <div class="info-box duration">
            <h2>Duration</h2>
            <p><span><?= $class->duration ?></span> minutes</p>
        </div>

        <div class="info-box capacity">
            <h2>Capacity</h2>
            <p><span><?= $class->capacity ?></span> people</p>
        </div>

        <div class="info-box difficulty">
            <h2>Difficulty</h2>
            <span class="badge <?= $class->difficulty ?>"><?= ucfirst($class->difficulty) ?></span>
        </div>

        <a href="#" class="btn secondary">Enroll now</a>
    </div>
<?php } ?>

<?php function output_class_trainer($class, $db) { ?>

    <div class="trainer">
        <section class="trainer-card info-box">
            <a href="profile.php?user_id=<?= $class->getTrainer($db)->id ?>">
                <img src="<?= getAvatar($class->getTrainer($db)->id) ?>" alt="<?= $class->getTrainer($db)->name ?>">
            </a>
            <h2><?= $class->getTrainer($db)->name ?></h2>
            <p class="description"><?= $class->getTrainer($db)->bio ?></p>
        </section>
    </div>
<?php } ?>

<?php function output_class_schedule($class, $userId, $db) { ?>
    <div class="schedule">
        <div>
            <?php
            $enrolled = $userId ? $class->getEnrolled($db, $userId) : [];
            foreach ($class->getSchedules($db) as $schedule) {
                foreach ($schedule->instances as $slot) {
                    $isEnrolled = in_array($slot->id, $enrolled);

                    if ($slot->spotsLeft == 0) {
                        $badge = 'advanced';
                        $label = 'Full';
                    } elseif ($slot->spotsLeft < $class->capacity / 2) {
                        $badge = 'intermediate';
                        $label = $slot->spotsLeft . ' spots';
                    } else {
                        $badge = 'beginner';
                        $label = $slot->spotsLeft . ' spots';
                    }
            ?>
                <section class="lesson">
                    <div>
                        <h2><?= date('l · d M', strtotime($slot->instanceDate)) ?></h2>
                        <span class="time"><?= $schedule->startTime ?></span>
                    </div>
                    <div>
                        <span class="badge <?= $badge ?>"><?= $label ?></span>
                        <?php if ($isEnrolled) { ?>
                            <form action="actions/action_unenroll.php" method="post"
                                class="enroll-form" data-action="disenroll" data-capacity="<?= $class->capacity ?>">
                                <input type="hidden" name="instance_id" value="<?= $slot->id ?>">
                                <button type="submit" class="btn secondary">Unenroll</button>
                            </form>
                        <?php } elseif ($slot->spotsLeft > 0) { ?>
                            <form action="actions/action_enroll.php" method="post"
                                class="enroll-form" data-action="enroll" data-capacity="<?= $class->capacity ?>">
                                <input type="hidden" name="instance_id" value="<?= $slot->id ?>">
                                <button type="submit" class="btn secondary">Enroll</button>
                            </form>
                        <?php } else { ?>
                            <button class="btn secondary" disabled>Full</button>
                        <?php } ?>
                    </div>
                </section>
            <?php } } ?>
        </div>
    </div>
<?php } ?>

<?php function output_class_about($class) { ?>
    <div class="about">
        <p><?= $class->descriptionLong ?></p>
    </div>
<?php } ?>
