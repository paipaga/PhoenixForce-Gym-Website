<?php function output_classes($categories, $trainers, $classes) { ?>
    <main>
        <header>
            <h1>Available classes</h1>
            <p>Choose from our wide range of classes designed for every fitness level.</p>
        </header>

        <?php output_filters($categories, $trainers); ?>
        <?php output_cards($classes); ?>
    </main>
<?php } ?>

<?php function output_filters($categories, $trainers) { ?>
    <section class="filter classes">
        <input type="checkbox" id="filter-toggle">

        <label for="filter-toggle" class="toggle">
            <span>Filters</span>
            <span class="arrow">▼</span>
        </label>

        <form class="body" method="get" action="classes.php">
            <select id="category" name="category" onchange="this.form.submit()">
                <option value="all">Any Category</option>
                <?php foreach ($categories as $category) { ?>
                    <option value="<?= $category['name'] ?>" 
                        <?= ($_GET['category'] ?? 'all') === $category['name'] ? 'selected' : '' ?>>
                        <?= ucfirst($category['name']) ?>
                    </option>
                <?php } ?>
            </select>

            <select id="trainer" name="trainer" onchange="this.form.submit()">
                <option value="all">Any Trainer</option>
                <?php foreach ($trainers as $trainer) { ?>
                    <option value="<?= $trainer['username'] ?>"
                        <?= ($_GET['trainer'] ?? 'all') === $trainer['username'] ? 'selected' : '' ?>>
                        <?= $trainer['name'] ?>
                    </option>
                <?php } ?>
            </select>

            <select id="day" name="day" onchange="this.form.submit()">
                <option value="all">Any Day</option>
                <option value="monday" <?= ($_GET['day'] ?? 'all') === 'monday' ? 'selected' : '' ?>>Monday</option>
                <option value="tuesday" <?= ($_GET['day'] ?? 'all') === 'tuesday' ? 'selected' : '' ?>>Tuesday</option>
                <option value="wednesday" <?= ($_GET['day'] ?? 'all') === 'wednesday' ? 'selected' : '' ?>>Wednesday</option>
                <option value="thursday" <?= ($_GET['day'] ?? 'all') === 'thursday' ? 'selected' : '' ?>>Thursday</option>
                <option value="friday" <?= ($_GET['day'] ?? 'all') === 'friday' ? 'selected' : '' ?>>Friday</option>
                <option value="saturday" <?= ($_GET['day'] ?? 'all') === 'saturday' ? 'selected' : '' ?>>Saturday</option>
            </select>

            <select id="time" name="time" onchange="this.form.submit()">
                <option value="all">Any Time</option>
                <option value="morning" <?= ($_GET['time'] ?? 'all') === 'morning' ? 'selected' : '' ?>>Morning (06:00-11:59)</option>
                <option value="afternoon" <?= ($_GET['time'] ?? 'all') === 'afternoon' ? 'selected' : '' ?>>Afternoon (12:00-17:59)</option>
                <option value="evening" <?= ($_GET['time'] ?? 'all') === 'evening' ? 'selected' : '' ?>>Evening (18:00-22:00)</option>
            </select>
        </form>
    </section>
<?php } ?>

<?php function output_cards($classes) { ?>
    <section class="card-grid">
        <?php foreach ($classes as $class) {
            output_class_card($class);
        } ?>
    </section>
<?php } ?>

<?php function output_class_card($class) { ?>
    <article class="class-card">
        <div class="thumbnail">
        <img src="../database/images/classes/<?= $class['image'] ?>" alt="<?= $class['name'] ?>">
        <span class="badge <?= $class['difficulty'] ?>"><?= ucfirst($class['difficulty']) ?></span>
        </div>

        <div class="body">
            <h2 class="title"><?= $class['class_name'] ?></h2>

            <ul class="info">
                <li><?= $class['duration'] ?></li>
                <li><?= $class['trainer_name'] ?></li>
            </ul>

            <p class="description"><?= $class['description_short'] ?></p>

            <footer>
                <span class="spots"><?= $class['next_slot']['spots_left'] ?></span>
                <a href="class.php?name=<?= urlencode($class['class_name']) ?>" class="btn secondary">Details</a>
            </footer>
        </div>
    </article>
<?php } ?>
