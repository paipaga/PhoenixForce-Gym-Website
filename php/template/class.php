<?php require_once('../utils/images.php'); ?>

<?php function output_class($class, $userId, $isAdmin, $isOwnTrainer, $db, $reviews, $userReview, $canReview) { ?>
    <main>
        <a href="classes.php" class="return-btn">&larr;</a>

        <section class="class-description">
            <?php output_class_header($class, $isAdmin); ?>

            <h1 class="details-h1">Details</h1>
            <?php output_class_details($class, $db); ?>

            <h1 class="trainer-h1">Trainer</h1>
            <?php output_class_trainer($class, $isAdmin, $db); ?>

            <h1 class="schedule-h1">Weekly Schedule</h1>
            <?php output_class_schedule($class, $userId, $isAdmin, $isOwnTrainer, $db); ?>

            <h1 class="about-h1">About this class</h1>
            <?php output_class_about($class); ?>

            <h1 class="reviews-h1">Reviews</h1>
            <?php output_class_reviews($class, $reviews, $userReview, $canReview, $isAdmin); ?>
        </section>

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
                <div class="menu">
                    <a href="create_class.php?class_id=<?= urlencode($class->id) ?>" class="item">
                        <i class="ti ti-pencil"></i> Edit Class
                    </a>
                    <form method="post" action="../actions/action_delete_class.php" id="delete-form">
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
            <span class="badge <?= htmlspecialchars($class->difficulty) ?>"><?= htmlspecialchars(ucfirst($class->difficulty)) ?></span>
        </div>

        <div class="info-box categories">
            <h2>Categories</h2>
            <div class="tags">
                <?php foreach ($class->getCategories($db) as $category) { ?>
                    <span class="badge intermediate"><?= htmlspecialchars(ucfirst($category->name)) ?></span>
                <?php } ?>
            </div>
        </div>
    </div>
<?php } ?>

<?php function output_class_trainer($class, $isAdmin, $db) { ?>
    <div class="trainer">
        <section class="trainer-card info-box">
            <?php if ($isAdmin && $class->getTrainer($db)->isAdmin) { ?>
                <i class="ti ti-crown admin-crown"></i>
            <?php } ?>
            <a href="profile.php?user_id=<?= urlencode($class->getTrainer($db)->id) ?>">
                <img src="<?= getAvatar($class->getTrainer($db)->id) ?>" alt="<?= htmlspecialchars($class->getTrainer($db)->name) ?>">
            </a>
            <h2><?= htmlspecialchars($class->getTrainer($db)->name) ?></h2>
            <p class="description"><?= htmlspecialchars($class->getTrainer($db)->bio) ?></p>
        </section>
    </div>
<?php } ?>

<?php function output_class_schedule($class, $userId, $isAdmin, $isOwnTrainer, $db) { ?>
    <div class="schedule">
        <div>
            <?php
            $canSeeAttendees = $isAdmin || $isOwnTrainer;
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
                <section class="lesson <?= $canSeeAttendees ? 'has-attendees' : '' ?>" data-capacity="<?= $class->capacity ?>">
                    <div class="lesson-main">
                        <div>
                            <h2><?= date('l · d M', strtotime($slot->instanceDate)) ?></h2>
                            <span class="time"><?= htmlspecialchars($schedule->startTime) ?></span>
                        </div>
                        <div>
                            <span class="badge <?= $badge ?>"><?= $label ?></span>
                            <?php if ($isEnrolled) { ?>
                                <form action="../actions/action_unenroll.php" method="post"
                                    class="enroll-form" data-action="disenroll" data-capacity="<?= $class->capacity ?>">
                                    <input type="hidden" name="instance_id" value="<?= $slot->id ?>">
                                    <button type="submit" class="btn secondary">Unenroll</button>
                                </form>
                            <?php } elseif ($slot->spotsLeft > 0 && !$isOwnTrainer) { ?>
                                <form action="../actions/action_enroll.php" method="post"
                                    class="enroll-form" data-action="enroll" data-capacity="<?= $class->capacity ?>">
                                    <input type="hidden" name="instance_id" value="<?= $slot->id ?>">
                                    <button type="submit" class="btn secondary">Enroll</button>
                                </form>
                            <?php } elseif (!$isOwnTrainer) { ?>
                                <button class="btn secondary" disabled>Full</button>
                            <?php } ?>
                        </div>
                    </div>
                    <?php if ($canSeeAttendees) {
                        $attendees = ClassInstance::getEnrolledUsers($db, $slot->id);
                        $trainerId = $class->getTrainer($db)->id;
                    ?>
                        <details class="attendees-details">
                            <summary><?= count($attendees) ?> enrolled</summary>
                            <div class="attendees">
                                <?php foreach ($attendees as $a) { ?>
                                    <div class="attendee-wrap">
                                        <button class="attendee-toggle" data-hamburguer title="<?= htmlspecialchars($a['name']) ?>">
                                            <img src="<?= getAvatar($a['id']) ?>" alt="<?= htmlspecialchars($a['name']) ?>">
                                        </button>
                                        <div class="attendee-menu">
                                            <?php if ($isAdmin) { ?>
                                                <button class="item danger" data-remove-enrollment
                                                    data-instance-id="<?= $slot->id ?>"
                                                    data-user-id="<?= htmlspecialchars($a['id']) ?>">
                                                    <i class="ti ti-user-minus"></i> Remove
                                                </button>
                                            <?php } ?>
                                            <a href="profile.php?user_id=<?= urlencode($a['id']) ?>" class="item">
                                                <i class="ti ti-user"></i> See profile
                                            </a>
                                        </div>
                                    </div>
                                <?php } ?>
                                <?php if ($isAdmin) {
                                    $enrolledIds = array_column($attendees, 'id');
                                    $enrollable = [];
                                    foreach (User::getAll($db) as $u) {
                                        if (in_array($u->id, $enrolledIds)) continue;
                                        if ($u->id === $trainerId) continue;
                                        if ($u->id === $userId) continue;
                                        $enrollable[] = ['id' => $u->id, 'name' => $u->name];
                                    }
                                ?>
                                    <div class="attendee-wrap add-wrap">
                                        <button class="add-enrollment-btn" data-add-toggle
                                            data-instance-id="<?= $slot->id ?>"
                                            data-users="<?= htmlspecialchars(json_encode($enrollable), ENT_QUOTES) ?>">
                                            <i class="ti ti-plus"></i>
                                        </button>
                                        <div class="add-enrollment-panel">
                                            <select class="add-user-select">
                                                <option value="" disabled selected>Select user...</option>
                                            </select>
                                            <button class="btn secondary add-user-btn" type="button">Add</button>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        </details>
                    <?php } ?>
                </section>
            <?php } } ?>
        </div>
    </div>
<?php } ?>

<?php function output_class_about($class) { ?>
    <div class="about">
        <p><?= htmlspecialchars($class->descriptionLong) ?></p>
    </div>
<?php } ?>

<?php function output_class_reviews($class, $reviews, $userReview, $canReview, $isAdmin) { ?>
    <div class="reviews">
        <?php if (!empty($reviews)) {
            $avg = round(array_sum(array_map(fn($review) => $review->rating, $reviews)) / count($reviews), 1);
        ?>
            <div class="reviews-summary">
                <span class="avg-rating"><?= $avg ?></span>
                <span class="stars-display"><?= str_repeat('★', (int) round($avg)) . str_repeat('☆', 5 - (int) round($avg)) ?></span>
                <span class="reviews-count"><?= count($reviews) ?> review<?= count($reviews) !== 1 ? 's' : '' ?></span>
            </div>
        <?php } ?>

        <?php if ($canReview) { ?>
            <form class="review-form" method="post" action="../actions/action_add_review.php">
                <input type="hidden" name="class_id" value="<?= htmlspecialchars($class->id) ?>">
                <div class="star-input">
                    <input type="radio" id="star5" name="rating" value="5" required>
                    <label for="star5" title="5 stars">★</label>
                    <input type="radio" id="star4" name="rating" value="4">
                    <label for="star4" title="4 stars">★</label>
                    <input type="radio" id="star3" name="rating" value="3">
                    <label for="star3" title="3 stars">★</label>
                    <input type="radio" id="star2" name="rating" value="2">
                    <label for="star2" title="2 stars">★</label>
                    <input type="radio" id="star1" name="rating" value="1">
                    <label for="star1" title="1 star">★</label>
                </div>
                <textarea name="comment" placeholder="Share your experience…" required maxlength="500"></textarea>
                <button type="submit" class="btn secondary">Post Review</button>
            </form>
        <?php } elseif ($userReview) { ?>
            <div class="user-review-notice">
                <span>Your review</span>
                <span class="stars-display"><?= str_repeat('★', $userReview->rating) . str_repeat('☆', 5 - $userReview->rating) ?></span>
            </div>
        <?php } ?>

        <?php if (empty($reviews)) { ?>
            <p class="no-reviews">No reviews yet<?= $canReview ? ' — be the first!' : '.' ?></p>
        <?php } else { ?>
            <div class="review-list">
                <?php foreach ($reviews as $review) { ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="review-author">
                                <span class="author-name"><?= htmlspecialchars($review->userName) ?></span>
                                <span class="stars-display"><?= str_repeat('★', $review->rating) . str_repeat('☆', 5 - $review->rating) ?></span>
                            </div>
                            <div class="review-meta">
                                <span class="review-date"><?= date('d M Y', strtotime($review->createdAt)) ?></span>
                                <?php if ($isAdmin) { ?>
                                    <form method="post" action="../actions/action_delete_review.php" class="delete-review-form">
                                        <input type="hidden" name="review_id" value="<?= $review->id ?>">
                                        <input type="hidden" name="class_id" value="<?= htmlspecialchars($class->id) ?>">
                                        <button type="submit" class="btn danger delete-review-btn" title="Delete review">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </form>
                                <?php } ?>
                            </div>
                        </div>
                        <p class="review-comment"><?= htmlspecialchars($review->comment) ?></p>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
<?php } ?>