<?php function output_main($zones, $isAdmin = false) { ?>
    <?php if ($isAdmin) { ?>
        <div class="delete popUp" id="zone-delete-popup">
            <div class="body">
                <h2>Delete Zone</h2>
                <p>This will permanently delete this zone. This cannot be undone.</p>
                <div class="actions">
                    <button type="button" class="btn secondary" id="cancel">Cancel</button>
                    <button type="button" class="btn danger" id="confirm">Delete</button>
                </div>
            </div>
        </div>
        <form method="post" action="../api/api_zone.php" id="zone-delete-form" data-popup="#zone-delete-popup">
            <input type="hidden" name="_method" value="DELETE">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="id" id="zone-delete-id" value="">
        </form>
    <?php } ?>
    <main>
        <?php output_hero(); ?>
        <?php output_zones($zones, $isAdmin); ?>
        <?php output_room(); ?>
    </main>
<?php } ?>

<?php function output_hero() { ?>
    <section class="hero">
        <h1>Gain your wings to success</h1>

        <div class="wrapper">
            <h2>3.99</h2>
            <ul>
                <li>
                    <h3>Bring friends!</h3>
                </li>
                <li>
                    <h3>Get a discont!</h3>
                </li>
            </ul>
        </div>

        <a href="<?= isset($_SESSION['user_id']) ? 'classes.php' : 'register.php' ?>" class="btn terciary">Join Now</a>
    </section>
<?php } ?>

<?php function output_zones($zones, $isAdmin = false) { ?>
    <section class="training-zones">
        <h1>PHOENIXFORCE Training Zones</h1>
        <div class="wrapper">
            <button class="slider-btn prev"><</button>
            <section class="card-grid">
                <?php foreach ($zones as $zone) { ?>
                    <?php output_zone_card($zone, $isAdmin); ?>
                <?php } ?>
                <?php if ($isAdmin) { ?>
                    <article class="class-card add-zone-card">
                        <div class="add-placeholder">
                            <div class="circle">
                                <i class="ti ti-plus" aria-hidden="true"></i>
                            </div>
                            <h3>Add Zone</h3>
                        </div>
                        <div class="body">
                            <form class="edit create" action="../api/api_zone.php" method="post">
                                <input type="hidden" name="_method" value="POST">
                                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                <div class="picture">
                                    <label for="picture-new-zone">
                                        <span class="placeholder">
                                            <i class="ti ti-photo" aria-hidden="true"></i> Upload zone image
                                        </span>
                                    </label>
                                    <input type="file" id="picture-new-zone" name="picture" accept="image/*" style="display:none">
                                </div>
                                <div class="group">
                                    <label for="name-new-zone">Name</label>
                                    <input type="text" id="name-new-zone" name="name" placeholder="Zone name" required>
                                </div>
                                <div class="group">
                                    <label for="description-new-zone">Description</label>
                                    <textarea id="description-new-zone" name="description" placeholder="Description"></textarea>
                                </div>
                                <footer>
                                    <button type="button" class="btn secondary cancel-btn">Cancel</button>
                                    <button type="submit" class="btn primary">Save</button>
                                </footer>
                            </form>
                        </div>
                    </article>
                <?php } ?>
            </section>
            <button class="slider-btn next">></button>
        </div>
    </section>
<?php } ?>

<?php function output_zone_card($zone, $isAdmin = false) { ?>
    <article class="class-card" <?= $isAdmin ? 'data-id="' . $zone->id . '"' : '' ?>>
        <a href="equipment.php#zone-<?= $zone->id ?>" class="thumbnail">
            <img src="<?= getZoneImage($zone->id) ?>" alt="<?= htmlspecialchars($zone->zone_name) ?>">
        </a>
        <div class="body">
            <div class="view">
                <h2 class="title"><?= htmlspecialchars($zone->zone_name) ?></h2>
                <p class="description"><?= htmlspecialchars($zone->description) ?></p>
                <?php if ($isAdmin) { ?>
                    <footer>
                        <div class="kebab">
                            <button type="button" class="toggle" data-hamburguer>
                                <i class="ti ti-dots-vertical"></i>
                                <i class="ti ti-x"></i>
                            </button>
                            <div class="dropdown menu">
                                <button type="button" class="item edit-btn">
                                    <i class="ti ti-pencil"></i> Edit
                                </button>
                                <button type="button" class="item danger delete-btn">
                                    <i class="ti ti-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </footer>
                <?php } ?>
            </div>
            <?php if ($isAdmin) { ?>
                <form class="edit" action="../api/api_zone.php" method="post">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                    <input type="hidden" name="id" value="<?= $zone->id ?>">
                    <div class="picture">
                        <?php $img = getZoneImage($zone->id); $hasPreview = !str_contains($img, 'default/'); ?>
                        <label for="picture-zone-<?= $zone->id ?>" class="<?= $hasPreview ? 'has-preview' : '' ?>"
                            <?= $hasPreview ? "style=\"background-image: url('{$img}');\"" : '' ?>>
                            <span class="placeholder">
                                <i class="ti ti-photo" aria-hidden="true"></i> Upload zone image
                            </span>
                        </label>
                        <input type="file" id="picture-zone-<?= $zone->id ?>" name="picture" accept="image/*" style="display:none">
                    </div>
                    <div class="group">
                        <label for="name-zone-<?= $zone->id ?>">Name</label>
                        <input type="text" id="name-zone-<?= $zone->id ?>" name="name" value="<?= htmlspecialchars($zone->zone_name) ?>" required>
                    </div>
                    <div class="group">
                        <label for="description-zone-<?= $zone->id ?>">Description</label>
                        <textarea id="description-zone-<?= $zone->id ?>" name="description"><?= htmlspecialchars($zone->description) ?></textarea>
                    </div>
                    <footer>
                        <button type="button" class="btn secondary cancel-btn">Cancel</button>
                        <button type="submit" class="btn primary">Save</button>
                    </footer>
                </form>
            <?php } ?>
        </div>
    </article>
<?php } ?>

<?php function output_room() { ?>
    <section class="gym-room">
        <h1>Our spaces</h1>
        <p>PHOENIXFORCE give you the tools to success!</p>
        <ul>
            <li id="cardio"><img src="../../database/images/room/cardio.jpg" alt="picture"></li>
            <li id="muscle"><img src="../../database/images/room/muscle.jpg" alt="picture"></li>
            <li id="free-weight"><img src="../../database/images/room/free-weight.jpg" alt="picture"></li>
            <li id="carpet"><img src="../../database/images/room/carpet.jpg" alt="picture"></li>
        </ul>
    </section>
<?php } ?>