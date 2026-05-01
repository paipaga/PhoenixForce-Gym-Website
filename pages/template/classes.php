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

        <div class="body">
            <select id="category">
                <option value="all">Any Category</option>

                <?php foreach ($categories as $category) { ?>
                    <option value="<?= $category['name'] ?>"> <?= ucfirst($category['name']) ?> </option>
                <?php } ?>
            </select>

            <select id="trainer">
                <option value="all">Any Trainer</option>

                <?php foreach ($trainers as $trainer) { ?>
                    <option value="<?= $trainer['username'] ?>"> <?= $trainer['name'] ?> </option>
                <?php } ?>
            </select>

            <select id="day">
                <option value="all">Any Day</option>
                <option value="monday">Monday</option>
                <option value="tuesday">Tuesday</option>
                <option value="wednesday">Wednesday</option>
                <option value="thursday">Thursday</option>
                <option value="friday">Friday</option>
                <option value="saturday">Saturday</option>
            </select>

            <select id="time">
                <option value="all">Any Time</option>
                <option value="morning">Morning (06:00-12:00)</option>
                <option value="afternoon">Afternoon (12:00-18:00)</option>
                <option value="evening">Evening (18:00-22:00)</option>
            </select>
        </div>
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
