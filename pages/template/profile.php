<?php function output_profile($user, $trainer, $specializations, $categories, $classes, $isOwner) { ?>
    <main>
        <header>
            <h1><?= $isOwner ? 'My Profile' : $user['name'] ?></h1>
            <?php if ($isOwner) { ?>
                <button class="btn secondary" id="edit-toggle">Edit Profile</button>
            <?php } ?>
        </header>

        <section class="profile">
            <?php output_profile_info($user, $trainer, $specializations); ?>
            
            <?php if ($isOwner) { ?>
                <?php output_profile_edit($user, $trainer, $specializations, $categories); ?>
            <?php } ?>

            <?php if ($trainer) { ?>
                <?php output_trainer_classes($classes); ?>
            <?php } ?>
        </section>
    </main>
    <?php if ($isOwner) { ?>
        <?php output_profile_javascript(); ?>
    <?php } ?>
<?php } ?>

<?php function output_profile_info($user, $trainer, $specializations) { ?>
    <?php require_once('helper/avatar.php'); ?>
    <div class="info">
        <img src="<?= getAvatar($user['id']) ?>" alt="<?= $user['name'] ?>">
        <h2><?= $user['name'] ?></h2>
        <p><?= $user['username'] ?></p>
        <p><?= $user['email'] ?></p>
        <?php if ($user['phone']) { ?>
            <p><?= $user['phone'] ?></p>
        <?php } ?>
        <?php if ($trainer) { ?>
            <div class="specializations">
                <?php foreach ($specializations as $spec) { ?>
                    <span class="badge beginner"><?= ucfirst($spec) ?></span>
                <?php } ?>
            </div>
            <p><?= $trainer['bio'] ?></p>
        <?php } ?>
    </div>
<?php } ?>

<?php function output_profile_edit($user, $trainer, $specializations, $categories) { ?>
    <div class="edit" style="display: none;">
        <form class="col2" action="actions/action_update_profile.php" 
              method="post" enctype="multipart/form-data">

            <div class="avatar group col2">
                <label for="profilepic" id="avatar-label" style="
                    background-image: url('<?= getAvatar($user['id']) ?>');
                    background-size: cover;
                    background-position: center;">
                    <span class="placeholder" style="display: none;">📷 Change photo</span>
                </label>
                <input type="file" id="profilepic" name="profilepic">
            </div>

            <div class="group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= $user['username'] ?>" required>
            </div>

            <div class="group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?= $user['name'] ?>" required>
            </div>

            <div class="group">
                <label for="birthday">Date of Birth</label>
                <input type="date" id="birthday" name="birthday" value="<?= $user['birthday'] ?>">
            </div>

            <div class="group">
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" value="<?= $user['phone'] ?>">
            </div>

            <div class="group col2">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= $user['email'] ?>">
            </div>

            <div class="group col2">
                <label for="password">New Password <span>(leave blank to keep current)</span></label>
                <input type="password" id="password" name="password" placeholder="••••••••">
            </div>

            <?php if ($trainer) { ?>
                <div class="group col2">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio"><?= $trainer['bio'] ?></textarea>
                </div>

                <div class="group col2">
                    <label>Specializations</label>
                    <div class="specializations">
                        <?php foreach ($categories as $category) { ?>
                            <label class="checkbox-label">
                                <input type="checkbox" name="specializations[]" 
                                       value="<?= $category['name'] ?>"
                                       <?= in_array($category['name'], $specializations) ? 'checked' : '' ?>>
                                <?= ucfirst($category['name']) ?>
                            </label>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>

            <button type="submit" class="btn primary col2">Save Changes</button>
        </form>
    </div>
<?php } ?>

<?php function output_trainer_classes($classes) { ?>
    <div class="classes">
        <h2>Classes</h2>
        <?php if (empty($classes)) { ?>
            <p>This trainer has no classes yet.</p>
        <?php } else { ?>
            <section class="card-grid">
                <?php foreach ($classes as $class) { ?>
                    <article class="class-card">
                        <div class="thumbnail">
                            <img src="../database/images/classes/<?= $class['image'] ?>" alt="<?= $class['class_name'] ?>">
                            <span class="badge <?= $class['difficulty'] ?>"><?= ucfirst($class['difficulty']) ?></span>
                        </div>
                        <div class="body">
                            <h2 class="title"><?= $class['class_name'] ?></h2>
                            <p class="description"><?= $class['description_short'] ?></p>
                            <footer>
                                <a href="class.php?name=<?= urlencode($class['class_name']) ?>" class="btn secondary">Details</a>
                            </footer>
                        </div>
                    </article>
                <?php } ?>
            </section>
        <?php } ?>
    </div>
<?php } ?>

<?php function output_profile_javascript() { ?>
<script>
    const editToggle = document.querySelector('#edit-toggle');
    const profileInfo = document.querySelector('.profile .info');
    const profileEdit = document.querySelector('.profile .edit');
    const profileImg = profileInfo.querySelector('img');
    const avatarLabel = profileEdit.querySelector('.avatar label');
    const trainerClasses = document.querySelector('.profile .classes');
    const profilepic = document.querySelector('#profilepic');

    const originalSrc = profileImg.src;

    editToggle.addEventListener('click', function() {
        const isEditing = profileEdit.style.display === 'none';

        if (isEditing) {
            profileInfo.style.display = 'none';
            profileEdit.style.display = '';
            if (trainerClasses) trainerClasses.style.display = 'none';
            editToggle.textContent = 'Cancel';
        } else {
            profileImg.src = originalSrc;
            avatarLabel.style.backgroundImage = `url(${originalSrc})`;
            profilepic.value = '';

            profileInfo.style.display = '';
            profileEdit.style.display = 'none';
            if (trainerClasses) trainerClasses.style.display = '';
            editToggle.textContent = 'Edit Profile';
        }
    });

    if (profilepic) {
        profilepic.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                alert('Please select an image file.');
                this.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                avatarLabel.style.backgroundImage = `url(${e.target.result})`;
                profileImg.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    }
</script>
<?php } ?>