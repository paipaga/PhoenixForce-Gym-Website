<?php require_once('../utils/images.php'); ?>

<?php function output_classes($categories, $trainers, $classes, $db, $isAdmin, $filterTrainer = 'all', $filterCategory = 'all', $filterDay = 'all', $filterTime = 'all') { ?>
    <main>
        <header>
            <h1>Available classes</h1>
            <p>Choose from our wide range of classes designed for every fitness level.</p>
        </header>

        <?php output_filters($categories, $trainers); ?>
        <?php output_cards($classes, $db, $isAdmin, $filterTrainer, $filterCategory, $filterDay, $filterTime); ?>
    </main>
<?php } ?>

<?php function output_filters($categories, $trainers) { ?>
    <section class="filter classes">
        <button type="button" class="toggle" data-hamburguer>
            <span>Filters</span>
            <span class="arrow">▼</span>
        </button>

        <form class="body" id="filter-body" method="get" action="classes.php">
            <select id="category" name="category">
                <option value="all">Any Category</option>
                <?php foreach ($categories as $category) { ?>
                    <option value="<?= htmlspecialchars($category->name) ?>"
                        <?= ($_GET['category'] ?? 'all') === $category->name ? 'selected' : '' ?>>
                        <?= htmlspecialchars(ucfirst($category->name)) ?>
                    </option>
                <?php } ?>
            </select>

            <select id="trainer" name="trainer">
                <option value="all">Any Trainer</option>
                <?php foreach ($trainers as $trainer) { ?>
                    <option value="<?= htmlspecialchars($trainer->id) ?>"
                        <?= ($_GET['trainer'] ?? 'all') === $trainer->id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($trainer->name) ?>
                    </option>
                <?php } ?>
            </select>

            <select id="day" name="day">
                <option value="all">Any Day</option>
                <option value="monday" <?= ($_GET['day'] ?? 'all') === 'monday' ? 'selected' : '' ?>>Monday</option>
                <option value="tuesday" <?= ($_GET['day'] ?? 'all') === 'tuesday' ? 'selected' : '' ?>>Tuesday</option>
                <option value="wednesday" <?= ($_GET['day'] ?? 'all') === 'wednesday' ? 'selected' : '' ?>>Wednesday</option>
                <option value="thursday" <?= ($_GET['day'] ?? 'all') === 'thursday' ? 'selected' : '' ?>>Thursday</option>
                <option value="friday" <?= ($_GET['day'] ?? 'all') === 'friday' ? 'selected' : '' ?>>Friday</option>
                <option value="saturday" <?= ($_GET['day'] ?? 'all') === 'saturday' ? 'selected' : '' ?>>Saturday</option>
                <option value="sunday" <?= ($_GET['day'] ?? 'all') === 'sunday' ? 'selected' : '' ?>>Sunday</option>
            </select>

            <select id="time" name="time">
                <option value="all">Any Time</option>
                <option value="morning" <?= ($_GET['time'] ?? 'all') === 'morning' ? 'selected' : '' ?>>Morning (06:00-11:59)</option>
                <option value="afternoon" <?= ($_GET['time'] ?? 'all') === 'afternoon' ? 'selected' : '' ?>>Afternoon (12:00-17:59)</option>
                <option value="evening" <?= ($_GET['time'] ?? 'all') === 'evening' ? 'selected' : '' ?>>Evening (18:00-22:00)</option>
            </select>
        </form>
    </section>
<?php } ?>

<?php function output_cards($classes, $db, $isAdmin, $filterTrainer = 'all', $filterCategory = 'all', $filterDay = 'all', $filterTime = 'all') { ?>
    <section class="card-grid" id="classes-grid">
        <?php foreach ($classes as $class) {
            output_class_card($class, $db);
        } ?>
        <?php if ($isAdmin) {
            $filterParams = array_filter([
                'trainer'  => $filterTrainer  !== 'all' ? $filterTrainer  : null,
                'category' => $filterCategory !== 'all' ? $filterCategory : null,
                'day'      => $filterDay      !== 'all' ? $filterDay      : null,
                'time'     => $filterTime     !== 'all' ? $filterTime     : null,
            ]);
            $createUrl = 'create_class.php' . ($filterParams ? '?' . http_build_query($filterParams) : '');
        ?>
            <a href="<?= htmlspecialchars($createUrl) ?>" class="add-card">
                <div class="circle">
                    <i class="ti ti-plus"></i>
                </div>
                <h2>Create Class</h2>
            </a>
        <?php } ?>
    </section>
<?php } ?>

<?php function output_class_card($class, $db) { ?>
    <article class="class-card">
        <div class="thumbnail">
            <img src="<?= getClassImage($class->id) ?>" alt="<?= htmlspecialchars($class->name) ?>">
            <span class="badge <?= htmlspecialchars($class->difficulty) ?>"><?= htmlspecialchars(ucfirst($class->difficulty)) ?></span>
        </div>

        <div class="body">
            <h2 class="title"><?= htmlspecialchars($class->name) ?></h2>

            <ul class="info">
                <li><?= $class->duration ?></li>
                <li><?= htmlspecialchars($class->getTrainer($db)->name) ?></li>
            </ul>

            <p class="description"><?= htmlspecialchars($class->descriptionShort) ?></p>

            <footer>
                <span class="spots"><?= ($class->getSchedules($db)[0]->instances[0] ?? null)?->spotsLeft ?? '' ?></span>
                <a href="class.php?class_id=<?= urlencode($class->id) ?>" class="btn secondary">Details</a>
            </footer>
        </div>
    </article>
<?php } ?>
