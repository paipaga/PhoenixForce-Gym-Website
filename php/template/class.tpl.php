<?php require_once('../utils/images.php'); ?>

<?php function output_class($class, $userId, $isAdmin, $isOwnTrainer, $db, $reviews, $userReview, $canReview, $pastInstances, $canSeeAttendees) { ?>
    <main class="class">
        <a href="classes.php" class="return-btn">&larr;</a>

        <section class="description">
            <?php output_class_header($class, $isAdmin); ?>

            <h1 class="details-h1">Details</h1>
            <?php output_class_details($class, $db); ?>

            <h1 class="trainer-h1">Trainer</h1>
            <?php output_class_trainer($class, $isAdmin, $db); ?>

            <div class="schedule-header">
                <h1 class="schedule-h1">Weekly Schedule</h1>
                <?php if ($isAdmin || $isOwnTrainer) { ?>
                    <button type="button" class="history-link">
                        <i class="ti ti-history"></i> View past sessions
                    </button>
                <?php } ?>
            </div>
            <?php output_class_schedule($class, $userId, $isAdmin, $isOwnTrainer, $db); ?>

            <h1 class="about-h1">About this class</h1>
            <?php output_class_about($class); ?>

            <h1 class="reviews-h1">Reviews</h1>
            <?php output_class_reviews($class, $reviews, $userReview, $canReview, $isAdmin); ?>
        </section>

        <?php if ($isAdmin || $isOwnTrainer) {
            output_class_history($class, $pastInstances, $canSeeAttendees, $isAdmin, $userId, $db);
        } ?>

        <?php if ($isAdmin) { ?>
            <div class="delete popUp">
                <div class="body">
                    <h2>Delete Class</h2>
                    <p>This will permanently delete <strong><?= htmlspecialchars($class->name) ?></strong>, including all its schedules and enrollments. This cannot be undone.</p>
                    <div class="actions">
                        <button type="button" class="btn secondary" id="cancel">Cancel</button>
                        <button type="button" class="btn danger" id="confirm">Delete</button>
                    </div>
                </div>
            </div>
            <div class="delete-review popUp">
                <div class="body">
                    <h2>Delete Review</h2>
                    <p>Are you sure you want to permanently delete this review? This cannot be undone.</p>
                    <div class="actions">
                        <button type="button" class="btn secondary" id="cancel">Cancel</button>
                        <button type="button" class="btn danger" id="confirm">Delete</button>
                    </div>
                </div>
            </div>
        <?php } ?>
    </main>
<?php } ?>

<?php function output_class_header($class, $isAdmin) { ?>
    <header>
        <img src="<?= getClassImage($class->id) ?>" alt="<?= htmlspecialchars($class->name) ?>">
        <h2 class="title"><?= htmlspecialchars($class->name) ?></h2>
        <?php if ($isAdmin) { ?>
            <div class="actions kebab">
                <button type="button" class="toggle btn secondary" data-hamburguer>
                    <i class="ti ti-dots-vertical"></i>
                    <i class="ti ti-x"></i>
                </button>
                <div class="dropdown menu">
                    <a href="create_class.php?class_id=<?= urlencode($class->id) ?>" class="item">
                        <i class="ti ti-pencil"></i> Edit Class
                    </a>
                    <form method="post" action="../api/api_classes.php" id="delete-form"
                            data-popup=".delete.popUp">
                        <input type="hidden" name="_method" value="DELETE">
                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                        <input type="hidden" name="class_id" value="<?= $class->id ?>">
                        <button type="button" class="item danger" id="delete-toggle">
                            <i class="ti ti-trash"></i> Delete Class
                        </button>
                    </form>
                </div>
            </div>
        <?php } ?>
    </header>
<?php } ?>

<?php function output_class_details($class, $db) { ?>
    <section class="details">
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
            <span class="badge <?= htmlspecialchars($class->difficulty) ?>"><?= htmlspecialchars(ucfirst($class->difficulty)) ?></span>
        </div>

        <div class="info-box categories">
            <h2>Categories</h2>
            <ul class="tags">
                <?php foreach ($class->getCategories($db) as $category) { ?>
                    <li class="badge intermediate"><?= htmlspecialchars(ucfirst($category->name)) ?></li>
                <?php } ?>
            </ul>
        </div>
    </section>
<?php } ?>

<?php function output_class_trainer($class, $isAdmin, $db) { ?>
    <section class="trainer">
        <div class="trainer-card info-box">
            <?php if ($isAdmin && $class->getTrainer($db)->isAdmin) { ?>
                <i class="ti ti-crown admin-crown"></i>
            <?php } ?>
            <a href="profile.php?user_id=<?= urlencode($class->getTrainer($db)->id) ?>">
                <img src="<?= getAvatar($class->getTrainer($db)->id) ?>" alt="<?= htmlspecialchars($class->getTrainer($db)->name) ?>">
            </a>
            <h2><?= htmlspecialchars($class->getTrainer($db)->name) ?></h2>
            <p class="description"><?= htmlspecialchars($class->getTrainer($db)->bio) ?></p>
        </div>
    </section>
<?php } ?>

<?php function output_class_schedule($class, $userId, $isAdmin, $isOwnTrainer, $db) { ?>
    <section class="schedule">
        <ul>
            <?php
                $canSeeAttendees = $isAdmin || $isOwnTrainer;
                $enrolled = $userId ? $class->getEnrolled($db, $userId) : [];
                $currentUser = ($isAdmin && $userId) ? User::getById($db, $userId) : null;
                foreach ($class->getSchedules($db) as $schedule) {
                    foreach ($schedule->instances as $slot) {
                        output_slot($slot, $class, $userId, $isAdmin, $isOwnTrainer,
                            in_array($slot->id, $enrolled), $canSeeAttendees, $currentUser, $db);
                    }
                }
            ?>
        </ul>
    </section>
<?php } ?>

<?php function output_slot($slot, $class, $userId, $isAdmin, $isOwnTrainer, $isEnrolled, $canSeeAttendees, $currentUser, $db) {
    if ($slot->spotsLeft == 0) { $badge = 'advanced'; $label = 'Full'; }
    elseif ($slot->spotsLeft < $class->capacity / 2) { $badge = 'intermediate'; $label = $slot->spotsLeft . ' spots'; }
    else { $badge = 'beginner'; $label = $slot->spotsLeft . ' spots'; }
?>
    <li class="lesson" data-capacity="<?= $class->capacity ?>"
    <?php if ($currentUser) { ?> data-user-id="<?= $currentUser->id ?>" 
    data-user-name="<?= htmlspecialchars($currentUser->name) ?>"<?php } ?>>
    <div class="body">
        <div>
            <h2><?= date('l · d M', strtotime($slot->instanceDate)) ?></h2>
            <span class="time"><?= htmlspecialchars($slot->startTime) ?></span>
        </div>
        <div>
            <span class="badge <?= $badge ?>"><?= $label ?></span>
            <?php output_enroll_form($slot, $class, $isEnrolled, $isOwnTrainer); ?>
        </div>
    </div>
    <?php if ($canSeeAttendees) output_slot_attendees($slot, $class, $userId, $isAdmin, $db); ?>
    </li>
<?php } ?>

<?php function output_enroll_form($slot, $class, $isEnrolled, $isOwnTrainer) { ?>
    <?php if ($isEnrolled) { ?>
        <form action="../api/api_enrollment.php" method="post"
                class="enroll-form" data-capacity="<?= $class->capacity ?>">
            <input type="hidden" name="_method" value="DELETE">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="instance_id" value="<?= $slot->id ?>">
            <button type="submit" class="btn secondary">Unenroll</button>
        </form>
    <?php } elseif (!$isOwnTrainer) { ?>
        <form action="../api/api_enrollment.php" method="post"
                class="enroll-form" data-capacity="<?= $class->capacity ?>">
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="instance_id" value="<?= $slot->id ?>">
            <button type="submit" class="btn secondary"<?php if ($slot->spotsLeft == 0) echo ' disabled'; ?>>
                <?= $slot->spotsLeft > 0 ? 'Enroll' : 'Full' ?>
            </button>
        </form>
    <?php } ?>
<?php } ?>

<?php function output_slot_attendees($slot, $class, $userId, $isAdmin, $db, $isPast = false) {
    $attendees = ClassInstance::getEnrolledUsers($db, $slot->id);
    $trainerId = $class->getTrainer($db)->id;
?>
    <details>
        <summary>
            <?php
                $count = count($attendees);
                if ($isPast) {
                    $capacity = $count + $slot->spotsLeft;
                    echo "$count/$capacity attended";
                } else {
                    echo "$count enrolled";
                }
            ?>
        </summary>
        <ul class="attendees">
            <?php foreach ($attendees as $attendee) { ?>
                <li class="attendee-card"<?php if ($isAdmin && $attendee['id'] === $userId) echo ' data-self'; ?>>
                    <button class="toggle" title="<?= htmlspecialchars($attendee['name']) ?>">
                        <img src="<?= getAvatar($attendee['id']) ?>" alt="<?= htmlspecialchars($attendee['name']) ?>">
                    </button>
                    <div class="dropdown menu">
                        <?php if ($isAdmin && $attendee['id'] !== $userId) { ?>
                            <button class="item danger" data-remove-enrollment
                                data-instance-id="<?= $slot->id ?>"
                                data-user-id="<?= $attendee['id'] ?>">
                                <i class="ti ti-user-minus"></i> Remove
                            </button>
                        <?php } ?>
                        <a href="profile.php?user_id=<?= urlencode($attendee['id']) ?>" class="item">
                            <i class="ti ti-user"></i> See profile
                        </a>
                    </div>
                </li>
            <?php } ?>
            <?php if ($isAdmin) {
                $enrolledIds = array_column($attendees, 'id');
                $enrollable = [];
                foreach (User::getAll($db) as $user) {
                    if (in_array($user->id, $enrolledIds)) continue;
                    if ($user->id === $trainerId) continue;
                    if ($user->id === $userId) continue;
                    $enrollable[] = ['id' => $user->id, 'name' => $user->name];
                }
            ?>
                <li class="attendee-card add">
                    <button <?php if ($slot->spotsLeft == 0 || count($enrollable) == 0) echo 'hidden '; ?>data-add-toggle
                        data-instance-id="<?= $slot->id ?>"
                        data-users="<?= htmlspecialchars(json_encode($enrollable), ENT_QUOTES) ?>">
                        <i class="ti ti-plus"></i>
                    </button>
                    <div class="dropdown menu">
                        <select class="select">
                            <option value="" disabled selected>Select user...</option>
                        </select>
                        <button class="btn secondary confirm" type="button">Add</button>
                    </div>
                </li>
            <?php } ?>
        </ul>
    </details>
<?php } ?>

<?php function output_class_about($class) { ?>
    <section class="about">
        <p><?= htmlspecialchars($class->descriptionLong) ?></p>
    </section>
<?php } ?>

<?php function output_class_reviews($class, $reviews, $userReview, $canReview, $isAdmin) { ?>
    <section class="reviews">
        <?php if (!empty($reviews)) {
            $avg = round(array_sum(array_map(fn($review) => $review->rating, $reviews)) / count($reviews), 1);
        ?>
            <header>
                <span class="avg-rating"><?= $avg ?></span>
                <span class="stars-display fraction">
                    <span class="back">☆☆☆☆☆</span>
                    <span class="front" style="width:<?= round($avg / 5 * 100, 2) ?>%">★★★★★</span>
                </span>
                <span class="count"><?= count($reviews) ?> review<?= count($reviews) !== 1 ? 's' : '' ?></span>
            </header>
        <?php } ?>

        <?php if ($canReview) { ?>
            <form method="post" action="../api/api_reviews.php">
                <input type="hidden" name="_method" value="POST">
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                <input type="hidden" name="class_id" value="<?= $class->id ?>">
                <header>
                    <h2>Your rating</h2>
                    <div class="star-input">
                        <label><input type="radio" name="rating" value="5">★</label>
                        <label><input type="radio" name="rating" value="4">★</label>
                        <label><input type="radio" name="rating" value="3">★</label>
                        <label><input type="radio" name="rating" value="2">★</label>
                        <label><input type="radio" name="rating" value="1">★</label>
                    </div>
                </header>
                <textarea name="comment" placeholder="Share your experience…" required maxlength="500"></textarea>
                <button type="submit" class="btn secondary">Post Review</button>
            </form>
        <?php } elseif ($userReview) { ?>
            <div class="notice">
                <span>Your review</span>
                <span class="stars-display"><?= str_repeat('★', $userReview->rating) . str_repeat('☆', 5 - $userReview->rating) ?></span>
            </div>
        <?php } ?>

        <?php if (empty($reviews)) { ?>
            <p class="empty">No reviews yet<?= $canReview ? ' - be the first!' : '.' ?></p>
        <?php } else { ?>
            <ul class="list">
                <?php foreach ($reviews as $review) { ?>
                <li>
                    <article class="review-card">
                        <header>
                            <div class="author">
                                <a href="profile.php?user_id=<?= urlencode($review->userId) ?>" class="avatar">
                                    <img src="<?= getAvatar($review->userId) ?>" alt="<?= htmlspecialchars($review->userName) ?>">
                                </a>
                                <span class="name"><?= htmlspecialchars($review->userName) ?></span>
                                <span class="stars-display"><?= str_repeat('★', $review->rating) . str_repeat('☆', 5 - $review->rating) ?></span>
                            </div>
                            <div class="meta">
                                <span class="date"><?= date('d M Y · H:i', strtotime($review->createdAt)) ?></span>
                                <?php if ($isAdmin) { ?>
                                    <form method="post" action="../api/api_reviews.php" class="delete-review-form" data-popup=".delete-review.popUp">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                        <input type="hidden" name="review_id" value="<?= $review->id ?>">
                                        <input type="hidden" name="class_id" value="<?= $class->id ?>">
                                        <button type="submit" class="btn danger delete-btn" title="Delete review">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </form>
                                <?php } ?>
                            </div>
                        </header>
                        <p class="comment"><?= htmlspecialchars($review->comment) ?></p>
                    </article>
                </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>
<?php } ?>

<?php function output_class_history($class, $pastInstances, $canSeeAttendees, $isAdmin, $userId, $db) { ?>
    <section class="history" hidden>
        <h1 class="history-h1">Past Sessions</h1>

        <div class="sessions">
            <?php output_history_stats($pastInstances, $db); ?>
            <?php output_history_sessions($pastInstances, $class, $canSeeAttendees, $isAdmin, $userId, $db); ?>
        </div>
    </section>
<?php } ?>

<?php function output_history_stats($pastInstances, $db) {
    $total = count($pastInstances);
    if ($total === 0) return;
    $totalAttendees = array_sum(array_map(fn($instance) => count(ClassInstance::getEnrolledUsers($db, $instance->id)), $pastInstances));
    $avgAttendees = round($totalAttendees / $total, 1);
?>
    <section class="history-stats">
        <div class="info-box">
            <h2>Sessions</h2>
            <p><span><?= $total ?></span> total</p>
        </div>
        <div class="info-box">
            <h2>Avg. Attendance</h2>
            <p><span><?= $avgAttendees ?></span> people</p>
        </div>
    </section>
<?php } ?>

<?php function output_history_sessions($pastInstances, $class, $canSeeAttendees, $isAdmin, $userId, $db) { ?>
    <section class="history-sessions">
        <?php if (empty($pastInstances)) { ?>
            <p class="empty">No past sessions yet.</p>
        <?php } else { ?>
            <ul>
                <?php foreach ($pastInstances as $instance) {
                    output_history_session($instance, $class, $canSeeAttendees, $isAdmin, $userId, $db);
                } ?>
            </ul>
        <?php } ?>
    </section>
<?php } ?>

<?php function output_history_session($instance, $class, $canSeeAttendees, $isAdmin, $userId, $db) {
    $trainer = $instance->getTrainer($db);
?>
    <li class="past-session">
        <div class="body">
            <div>
                <h2><?= date('l · d M Y', strtotime($instance->instanceDate)) ?></h2>
                <span class="time"><?= htmlspecialchars($instance->startTime) ?></span>
            </div>
            <div class="trainer-row">
                <a href="profile.php?user_id=<?= urlencode($instance->trainerId) ?>">
                    <img src="<?= getAvatar($instance->trainerId) ?>"
                            alt="<?= htmlspecialchars($trainer->name) ?>">
                </a>
                <span><?= htmlspecialchars($trainer->name) ?></span>
                <span class="sep">·</span>
                <span><?= $instance->duration ?> min</span>
            </div>
        </div>

        <?php if ($canSeeAttendees) output_slot_attendees($instance, $class, $userId, false, $db, true); ?>
    </li>
<?php } ?>