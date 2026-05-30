<?php require_once('../utils/images.php'); ?>

<?php function output_create_class($trainers, $allCategories = [], $class = null, $schedules = [], $classCategories = [], $defaultTrainerId = '') {
    $isEdit = $class !== null;
?>
    <main>
        <a href="<?= $isEdit ? 'class.php?class_id=' . urlencode($class->id) : 'classes.php' ?>" class="return-btn">&larr;</a>

        <form class="create-class" action="../api/api_classes.php"
                    method="post" enctype="multipart/form-data">

            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <?php if ($isEdit) { ?>
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" name="class_id" value="<?= $class->id ?>">
            <?php } else { ?>
                <input type="hidden" name="_method" value="POST">
            <?php } ?>

            <?php output_class_thumbnail($class); ?>
            <?php output_class_info($trainers, $allCategories, $class, $classCategories, $defaultTrainerId); ?>
            <?php output_class_schedule($schedules); ?>

            <button type="submit" class="btn primary create-submit">
                <?= $isEdit ? 'Save Changes' : 'Create Class' ?>
            </button>
        </form>
    </main>
<?php } ?>

<?php function output_class_thumbnail($class) {
    $isEdit = $class !== null;
    $imgPath = $isEdit ? '../../database/images/classes/' . $class->id . '.jpg' : '';
    $hasImage = $isEdit && file_exists($imgPath);
?>
    <section class="thumb">
        <label for="classpic"
            <?php if ($hasImage) { ?>
                style="background-image: url('<?= getClassImage($class->id) ?>'); background-size: cover; background-position: center;"
            <?php } ?>>
            <span class="placeholder" <?= $hasImage ? 'style="display:none"' : '' ?>>
                <i class="ti ti-photo"></i> Upload class image
            </span>
        </label>
        <input type="file" id="classpic" name="classpic" accept="image/*" style="display:none">
    </section>
<?php } ?>

<?php function output_class_info($trainers, $allCategories, $class, $classCategories, $defaultTrainerId) {
    $isEdit = $class !== null;
?>
    <section class="info">
        <div class="group">
            <label for="name">Class Name</label>
            <input type="text" id="name" name="name"
                    value="<?= $isEdit ? htmlspecialchars($class->name) : '' ?>"
                    placeholder="Class Name" required>
        </div>

        <div class="group">
            <label for="trainer_id">Trainer</label>
            <select id="trainer_id" name="trainer_id" required>
                <option value="">Select a trainer</option>
                <?php foreach ($trainers as $trainer) { ?>
                    <option value="<?= $trainer->id ?>"
                        <?= ($isEdit ? $trainer->id === $class->trainer_id : $trainer->id === $defaultTrainerId) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($trainer->name) ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="group">
            <label for="capacity">Capacity</label>
            <input type="number" id="capacity" name="capacity" min="4" max="30"
                   value="<?= $isEdit ? $class->capacity : '' ?>" placeholder="20" required>
        </div>

        <div class="group">
            <label for="duration">Duration (minutes)</label>
            <input type="number" id="duration" name="duration" min="20" max="180"
                   value="<?= $isEdit ? $class->duration : '' ?>" placeholder="60" required>
        </div>

        <div class="group">
            <label for="difficulty">Difficulty</label>
            <select id="difficulty" name="difficulty" required>
                <option value="" <?= !$isEdit ? '' : 'style="display:none"' ?>>Select difficulty</option>
                <option value="beginner" <?= $isEdit && $class->difficulty === 'beginner' ? 'selected' : '' ?>>Beginner</option>
                <option value="intermediate" <?= $isEdit && $class->difficulty === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
                <option value="advanced" <?= $isEdit && $class->difficulty === 'advanced' ? 'selected' : '' ?>>Advanced</option>
            </select>
        </div>

        <fieldset class="group">
            <legend>
                Categories
                <button type="button" class="category-edit-toggle">
                    <i class="ti ti-pencil"></i><span>Edit</span>
                </button>
            </legend>
            <div class="categories-list category-checkboxes" data-input-name="categories[]">
                <?php foreach ($allCategories as $category) { ?>
                    <label>
                        <input type="checkbox" name="categories[]"
                               value="<?= htmlspecialchars($category->name) ?>"
                               <?= in_array($category->name, $classCategories) ? 'checked' : '' ?>>
                        <?= htmlspecialchars(ucfirst($category->name)) ?>
                        <button type="button" class="category-delete"
                                data-category="<?= htmlspecialchars($category->name) ?>"
                                title="Delete category">&times;</button>
                    </label>
                <?php } ?>
            </div>
            <div class="add-category">
                <input type="text" class="new-cat-name" placeholder="New category…" maxlength="30">
                <button type="button" class="btn secondary add-cat-btn">+ Add</button>
            </div>
        </fieldset>

        <div class="group">
            <label for="summary">Short Description</label>
            <input type="text" id="summary" name="summary"
                   value="<?= $isEdit ? htmlspecialchars($class->descriptionShort) : '' ?>"
                   placeholder="Brief summary shown on cards" required>
        </div>

        <div class="group">
            <label for="description">Full Description</label>
            <textarea id="description" name="description"
                    placeholder="Full class description..."><?= $isEdit ? htmlspecialchars($class->descriptionLong) : '' ?></textarea>
        </div>
    </section>
<?php } ?>

<?php function output_class_schedule($schedules) { ?>
    <section class="schedule">
        <header>
            <h2>Weekly Schedule</h2>
            <button type="button" class="btn secondary" id="add-schedule">+ Add slot</button>
        </header>

        <ul class="list">
            <?php
            $slots = (!empty($schedules)) ? $schedules : [['weekday' => 'monday', 'start_time' => '09:00']];
            foreach ($slots as $i => $slot) { ?>
                <li class="entry">
                    <select name="schedules[<?= $i ?>][weekday]" required>
                        <?php foreach (['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $day) { ?>
                            <option value="<?= $day ?>" <?= ($slot['weekday'] ?? '') === $day ? 'selected' : '' ?>>
                                <?= ucfirst($day) ?>
                            </option>
                        <?php } ?>
                    </select>
                    <input type="time" name="schedules[<?= $i ?>][start_time]"
                           value="<?= htmlspecialchars(substr($slot['start_time'] ?? '09:00', 0, 5)) ?>" required>
                    <button type="button" class="btn secondary remove-schedule"
                        <?= count($slots) === 1 ? 'disabled' : '' ?>>✕</button>
                </li>
            <?php } ?>
        </ul>
    </section>
<?php } ?>
