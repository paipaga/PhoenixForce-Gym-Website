<?php function output_class($class) { ?>
    <main>
        <a href="classes.php" class="return-btn">&larr;</a>

        <section class="class-description">
            <?php output_class_header($class); ?>

            <h1 class="details-h1">Details</h1>
            <?php output_class_details($class); ?>

            <h1 class="trainer-h1">Trainer</h1>
            <?php output_class_trainer($class); ?>

            <h1 class="schedule-h1">Weekly Schedule</h1>
            <?php output_class_schedule($class); ?>

            <h1 class="about-h1">About this class</h1>
            <?php output_class_about($class); ?>
        </section>
    </main>
    <?php output_class_javascript($class); ?>
<?php } ?>

<?php function output_class_header($class) { ?>
    <header>
        <img src="../database/images/classes/<?= $class['image'] ?>" alt="<?= $class['class_name'] ?>">
        <h2 class="title"><?= $class['class_name'] ?></h2>
    </header>
<?php } ?>

<?php function output_class_details($class) { ?>
    <div class="details">
        <div class="info-box duration">
            <h2>Duration</h2>
            <p><span><?= $class['duration'] ?></span> minutes</p>
        </div>

        <div class="info-box capacity">
            <h2>Capacity</h2>
            <p><span><?= $class['capacity'] ?></span> people</p>
        </div>

        <div class="info-box difficulty">
            <h2>Difficulty</h2>
            <span class="badge <?= $class['difficulty'] ?>"><?= ucfirst($class['difficulty']) ?></span>
        </div>

        <a href="#" class="btn secondary">Enroll now</a>
    </div>
<?php } ?>

<?php function output_class_trainer($class) { ?>
    <?php require_once('helper/avatar.php'); ?>

    <div class="trainer">
        <section class="trainer-card info-box">
            <a href="profile.php?user_id=<?= $class['trainer_id'] ?>">
                <img src="<?= getAvatar($class['trainer_id']) ?>" alt="<?= $class['trainer_name'] ?>">
            </a>
            <h2><?= $class['trainer_name'] ?></h2>
            <p class="description"><?= $class['bio'] ?></p>
        </section>
    </div>
<?php } ?>

<?php function output_class_schedule($class) { ?>
    <div class="schedule">
		<div>
            <?php foreach ($class['schedule'] as $slot) { 
                $isEnrolled = in_array($slot['instance_id'], $class['enrolled']);

                if ($slot['spots_left'] == 0) {
                    $badge = 'advanced';
                    $label = 'Full';
                } elseif ($slot['spots_left'] < $class['capacity'] / 2) {
                    $badge = 'intermediate';
                    $label = $slot['spots_left'] . ' spots';
                } else {
                    $badge = 'beginner';
                    $label = $slot['spots_left'] . ' spots';
                }
            ?>
                <section class="lesson">
                    <div>
                        <h2><?= date('l · d M', strtotime($slot['instance_date'])) ?></h2>
                        <span class="time"><?= $slot['start_time'] ?></span>
                    </div>
                    <div>
                        <span class="badge <?= $badge ?>"><?= $label ?></span>
                        <?php if ($isEnrolled) { ?>
                            <form action="actions/action_unenroll.php" method="post" 
                                class="enroll-form" data-action="disenroll">
                                <input type="hidden" name="class_name" value="<?= $class['class_name'] ?>">
                                <input type="hidden" name="instance_id" value="<?= $slot['instance_id'] ?>">
                                <button type="submit" class="btn secondary">Unenroll</button>
                            </form>
                        <?php } elseif ($slot['spots_left'] > 0) { ?>
                            <form action="actions/action_enroll.php" method="post"
                                class="enroll-form" data-action="enroll">
                                <input type="hidden" name="class_name" value="<?= $class['class_name'] ?>">
                                <input type="hidden" name="instance_id" value="<?= $slot['instance_id'] ?>">
                                <button type="submit" class="btn secondary">Enroll</button>
                            </form>
                        <?php } else { ?>
                            <button class="btn secondary" disabled>Full</button>
                        <?php } ?>
                    </div>
                </section>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<?php function output_class_about($class) { ?>
    <div class="about">
        <p><?= $class['description_long'] ?></p>
    </div>
<?php } ?>

<?php function output_class_javascript($class) { ?>
    <script>
        document.querySelectorAll('.enroll-form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const action = this.dataset.action;
                const instanceId = this.querySelector('[name="instance_id"]').value;
                const button = this.querySelector('button');
                const form = this;

                const xhr = new XMLHttpRequest();
                xhr.open('POST', this.action);

                xhr.onload = function() {
                    if (xhr.status === 200) {
                        const data = JSON.parse(xhr.responseText);

                        if (data.success) {
                            const badge = form.closest('.lesson').querySelector('.badge');

                            if (action === 'enroll') {
                                button.textContent = 'Unenroll';
                                form.action = form.action.replace('action_enroll', 'action_unenroll');
                                form.dataset.action = 'disenroll';
                                
                                const capacity = <?= $class['capacity'] ?>;
                                const spots = data.spots_left;
                                if (spots == 0) {
                                    badge.className = 'badge advanced';
                                    badge.textContent = 'Full';
                                } else if (spots < capacity / 2) {
                                    badge.className = 'badge intermediate';
                                    badge.textContent = spots + ' spots';
                                } else {
                                    badge.className = 'badge beginner';
                                    badge.textContent = spots + ' spots';
                                }
                            } else {
                                button.textContent = 'Enroll';
                                form.action = form.action.replace('action_unenroll', 'action_enroll');
                                form.dataset.action = 'enroll';

                                const capacity = <?= $class['capacity'] ?>;
                                const spots = data.spots_left;
                                if (spots < capacity / 2) {
                                    badge.className = 'badge intermediate';
                                    badge.textContent = spots + ' spots';
                                } else {
                                    badge.className = 'badge beginner';
                                    badge.textContent = spots + ' spots';
                                }
                            }
                        } else {
                            alert(data.error);
                        }
                    }
                };

                const formData = new FormData(form);
                xhr.send(formData);
            });
        });
    </script>
<?php } ?>