<?php require_once('../utils/images.php'); ?>

<?php function output_profile($user, $classes, $isOwner, $isAdmin, $categories, $db, $messages = [], $conversations = [], $sessionUserId = '') { ?>
    <main>
        <a href="members.php" class="return-btn">&larr;</a>

        <section class="profile">
            <header>
                <h1><?= $isOwner ? 'My Profile' : 'Profile' ?></h1>
            </header>
            <div class="panel">
                <?php output_profile_info($user, $db, $isAdmin); ?>

                <?php if ($isOwner || ($isAdmin && !$user->isAdmin)) { ?>
                    <?php if (!$user->isDeleted()) output_profile_edit($user, $categories, $db, $isAdmin, $isOwner); ?>
                    <?php output_kebab_menu($user, $isAdmin, $isOwner); ?>
                <?php } ?>
            </div>

            <?php if ($user instanceof Trainer) { ?>
                <?php output_trainer_classes($classes, $user->id, $isAdmin, $db); ?>
            <?php } ?>
            <?php if ($user instanceof Trainer || $isOwner) { ?>
                <?php output_messages($user, $messages, $conversations, $sessionUserId, $isOwner, $db); ?>
            <?php } ?>
        </section>

        <?php if (!$isOwner && $isAdmin && !$user->isAdmin) { ?>
            <div id="user-action-popup" class="<?= $user->isDeleted() ? 'recover' : 'delete' ?> popUp">
                <div class="body">
                    <?php if ($user->isDeleted()) { ?>
                        <h2>Recover Account</h2>
                        <p>This will recover <strong><?= htmlspecialchars($user->name) ?></strong>'s account and all associated data.</p>
                        <div class="actions">
                            <button type="button" class="btn secondary" id="cancel">Cancel</button>
                            <button type="button" class="btn success" id="confirm">Recover</button>
                        </div>
                    <?php } else { ?>
                        <h2>Delete Account</h2>
                        <p>This will delete <strong><?= htmlspecialchars($user->name) ?></strong>'s account and all associated data.</p>
                        <div class="actions">
                            <button type="button" class="btn secondary" id="cancel">Cancel</button>
                            <button type="button" class="btn danger" id="confirm">Delete</button>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    </main>
<?php } ?>

<?php function output_profile_info($user, $db, $isAdmin) { ?>
    <article class="info-box <?= ($isAdmin && $user->isDeleted()) ? 'deleted' : '' ?>">
        <?php if ($isAdmin && $user->isAdmin) { ?>
            <i class="ti ti-crown admin-crown"></i>
        <?php } ?>
        <img src="<?= getAvatar($user->id) ?>" alt="<?= htmlspecialchars($user->name) ?>">
        <section class="info">
            <h2 data-profile-field="name"><?= htmlspecialchars($user->name) ?></h2>

            <section>
                <p><i class="ti ti-hash"></i> <span data-profile-field="username"><?= htmlspecialchars($user->username) ?></span></p>
                <p><i class="ti ti-mail"></i> <span data-profile-field="email"><?= htmlspecialchars($user->email) ?></span></p>
                <p><i class="ti ti-phone"></i> <span data-profile-field="phone"><?= htmlspecialchars($user->phone) ?></span></p>
            </section>

            <?php if ($user instanceof Trainer) { ?>
                <section>
                    <ul class="specializations" data-profile-field="specializations">
                        <?php foreach ($user->getSpecializations($db) as $spec) { ?>
                            <li class="badge intermediate"><?= htmlspecialchars(ucfirst($spec->name)) ?></li>
                        <?php } ?>
                    </ul>
                </section>

                <section class="bio">
                    <p data-profile-field="bio"><?= htmlspecialchars($user->bio) ?></p>
                </section>
            <?php } ?>
        </section>
    </article>
<?php } ?>

<?php function output_profile_edit($user, $categories, $db, $isAdmin, $isOwner) { ?>
    <section class="edit">
        <form class="col2" action="../api/api_user.php"
                method="post" enctype="multipart/form-data">

            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">

            <div class="avatar group col2">
                <label for="profilepic">
                    <span class="placeholder">📷 Change photo</span>
                </label>
                <input type="file" id="profilepic" name="profilepic">
            </div>

            <div class="group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($user->username) ?>" required>
            </div>

            <div class="group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($user->name) ?>" required>
            </div>

            <div class="group">
                <label for="birthday">Date of Birth</label>
                <input type="date" id="birthday" name="birthday" value="<?= htmlspecialchars($user->birthday) ?>">
            </div>

            <div class="group">
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user->phone) ?>">
            </div>

            <div class="group col2">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($user->email) ?>">
            </div>

            <div class="group col2">
                <label for="password">New Password <span>(leave blank to keep current)</span></label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="••••••••">
                    <button type="button" class="toggle-password">
                        <i class="ti ti-eye eye-icon"></i>
                        <i class="ti ti-eye-off eye-off-icon" style="display:none"></i>
                    </button>
                </div>
            </div>

            <?php if($isAdmin) { ?>
		        <div class="group col2">
			        <label class="toggle-label" for="isTrainer">
				        Trainer<input type="checkbox" id="isTrainer" name="isTrainer" <?= ($user instanceof Trainer) ? 'checked' : '' ?>>
			        </label>
		        </div>
		    <?php } ?>

            <?php if($isAdmin && !$isOwner) { ?>
		        <div class="group col2">
			        <label class="toggle-label" for="isAdmin">
				        Admin<input type="checkbox" id="isAdmin" name="isAdmin" <?= $user->isAdmin ? 'checked' : '' ?>>
			        </label>
		        </div>
		    <?php } ?>

            <?php
                $isTrainer = $user instanceof Trainer;
                $selectedNames = $isTrainer ? array_map(fn($spec) => $spec->name, $user->getSpecializations($db)) : [];
            ?>
            <div id="trainer-fields" <?= !$isTrainer ? 'style="display:none"' : '' ?>>
                <div class="group col2">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio"><?= $isTrainer ? htmlspecialchars($user->bio) : '' ?></textarea>
                </div>

                <fieldset class="group col2">
                    <legend>
                        Specializations
                        <?php if ($isAdmin) { ?>
                            <button type="button" class="category-edit-toggle">
                                <i class="ti ti-pencil"></i><span>Edit</span>
                            </button>
                        <?php } ?>
                    </legend>
                    <div class="specializations category-checkboxes" data-input-name="specializations[]">
                        <?php foreach ($categories as $category) { ?>
                            <label>
                                <input type="checkbox" name="specializations[]"
                                    value="<?= htmlspecialchars($category->name) ?>"
                                    <?= in_array($category->name, $selectedNames) ? 'checked' : '' ?>
                                >
                                <?= htmlspecialchars(ucfirst($category->name)) ?>
                                <?php if ($isAdmin) { ?>
                                    <button type="button" class="category-delete"
                                            data-category="<?= htmlspecialchars($category->name) ?>"
                                            title="Delete category">&times;</button>
                                <?php } ?>
                            </label>
                        <?php } ?>
                    </div>
                    <?php if ($isAdmin) { ?>
                        <div class="add-category">
                            <input type="text" class="new-cat-name" placeholder="New category…" maxlength="30">
                            <button type="button" class="btn secondary add-cat-btn">+ Add</button>
                        </div>
                    <?php } ?>
                </fieldset>
            </div>

            <input type="hidden" name="user_id" value="<?= $user->id ?>">
            <button type="submit" class="btn primary col2">Save Changes</button>
        </form>
    </section>
<?php } ?>

<?php function output_trainer_classes($classes, $trainerId = '', $canCreate = false, $db) { ?>
    <section class="classes">
        <h1>Classes</h1>
        <?php if (empty($classes) && !$canCreate) { ?>
            <p>This trainer has no classes yet.</p>
        <?php } else { ?>
            <section class="card-grid">
                <?php foreach ($classes as $class) { ?>
                    <article class="class-card">
                        <div class="thumbnail">
                            <img src="<?= getClassImage($class->id) ?>" alt="<?= htmlspecialchars($class->name) ?>">
                            <span class="badge <?= htmlspecialchars($class->difficulty) ?>"><?= htmlspecialchars(ucfirst($class->difficulty)) ?></span>
                        </div>
                        <div class="body">
                            <h2 class="title"><?= htmlspecialchars($class->name) ?></h2>

                            <p class="description"><?= htmlspecialchars($class->descriptionShort) ?></p>
                            <footer>
                                <span class="spots"><?= ($class->getSchedules($db)[0]->instances[0] ?? null)?->spotsLeft ?? '' ?></span>
                                <a href="class.php?class_id=<?= urlencode($class->id) ?>" class="btn secondary">Details</a>
                            </footer>
                        </div>
                    </article>
                <?php } ?>
                <?php if ($canCreate) { ?>
                    <a href="create_class.php?trainer=<?= urlencode($trainerId) ?>" class="add-card">
                        <div class="circle">
                            <i class="ti ti-plus"></i>
                        </div>
                        <h2>Create Class</h2>
                    </a>
                <?php } ?>
            </section>
        <?php } ?>
    </section>
<?php } ?>

<?php function output_messages($trainer, $messages, $conversations, $sessionUserId, $isOwner, $db) { ?>
    <article class="messages">
        <h1>Messages</h1>

        <?php if ($isOwner && !empty($conversations)) { ?>
            <section class="conversations">
                <?php foreach ($conversations as $conversation) { ?>
                    <?php $member = User::getByIdAny($db, $conversation['member_id']); if (!$member) continue; ?>
                    <div class="conversation-wrapper <?= ($conversation['member_id'] === ($conversation['active'] ?? '')) ? 'active' : '' ?>">
                        <a href="profile.php?user_id=<?= urlencode($trainer->id) ?>&with=<?= urlencode($conversation['member_id']) ?>"
                           class="conversation-item">
                            <img src="<?= getAvatar($member->id) ?>" alt="<?= htmlspecialchars($member->name) ?>">
                            <span><?= htmlspecialchars($member->name) ?></span>
                        </a>
                        <button type="button" class="conversation-delete" data-partner-id="<?= htmlspecialchars($conversation['member_id']) ?>" data-csrf="<?= $_SESSION['csrf'] ?>" aria-label="Delete conversation">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                <?php } ?>
            </section>
        <?php } ?>

        <?php if (!empty($messages)) { ?>
            <section class="thread">
                <?php foreach ($messages as $msg) { ?>
                    <div class="bubble <?= $msg->sender_id === $sessionUserId ? 'mine' : 'theirs' ?>">
                        <p><?= htmlspecialchars($msg->content) ?></p>
                        <time><?= date('d/m/y H:i', strtotime($msg->created_at)) ?></time>
                    </div>
                <?php } ?>
            </section>
        <?php } else { ?>
            <p class="no-messages">No messages yet.</p>
        <?php } ?>

        <?php if ($sessionUserId && ($sessionUserId !== $trainer->id || !empty($conversations))) { ?>
            <?php $receiverId = $isOwner ? ($conversations[0]['active'] ?? '') : $trainer->id; ?>
            <?php if ($receiverId) { ?>
                <form class="message-form" method="post" action="../api/api_messages.php">
                    <input type="hidden" name="_method" value = "POST">
                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                    <input type="hidden" name="receiver_id" value="<?= htmlspecialchars($receiverId) ?>">
                    <textarea name="content" placeholder="Write a message…" required></textarea>
                    <button type="submit" class="btn primary">Send</button>
                </form>
            <?php } ?>
        <?php } ?>
    </article>
<?php } ?>

<?php function output_kebab_menu($user, $isAdmin, $isOwner) { ?>
    <div class="actions kebab">
        <button type="button" class="toggle btn secondary" data-hamburguer>
            <i class="ti ti-dots-vertical"></i>
            <i class="ti ti-x"></i>
        </button>
        <div class="dropdown menu">
            <?php if (!$user->isDeleted()) { ?>
                <button type="button" class="item" id="edit-toggle">
                    <i class="ti ti-pencil"></i> <span>Edit Profile</span>
                </button>
            <?php } ?>
            <?php if (!$isOwner && $isAdmin && !$user->isAdmin) { ?>
                <form method="post" action="../api/api_user.php" id="delete-form" data-popup="#user-action-popup">
                    <input type="hidden" name="_method" value="<?= $user->isDeleted() ? 'PUT' : 'DELETE' ?>">
                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                    <input type="hidden" name="user_id" value="<?= $user->id ?>">
                    <button type="submit" class="item <?= $user->isDeleted() ? 'success' : 'danger' ?>" id="delete-toggle">
                        <i class="ti ti-<?= $user->isDeleted() ? 'restore' : 'trash' ?>"></i> <?= $user->isDeleted() ? 'Recover Profile' : 'Delete Profile' ?>
                    </button>
                </form>
            <?php } ?>
        </div>
    </div>
<?php } ?>