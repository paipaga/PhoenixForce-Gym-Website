<?php function output_equipment($zones, $db, $isAdmin) { ?>
    <?php if ($isAdmin) { ?>
        <div class="delete popUp">
            <div class="body">
                <h2>Delete Equipment</h2>
                <p>This will permanently delete this equipment. This cannot be undone.</p>
                <div class="actions">
                    <button type="button" class="btn secondary" id="cancel">Cancel</button>
                    <button type="button" class="btn danger" id="confirm">Delete</button>
                </div>
            </div>
        </div>
        <form method="post" action="../api/api_equipment.php" id="delete-form" data-popup=".delete.popUp">
            <input type="hidden" name="_method" value="DELETE">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="id" id="eq-delete-id" value="">
        </form>
    <?php } ?>
    <main class="equipment">
        <header>
            <h1>Equipment</h1>
            <p>Discover the equipment available in each of our training zones.</p>
        </header>

        <?php foreach ($zones as $zone) { ?>
            <section id="zone-<?= $zone->id ?>">
                <header>
                    <h2><?= htmlspecialchars($zone->zone_name) ?></h2>
                    <p><?= htmlspecialchars($zone->description) ?></p>
                </header>
                <ul class="card-grid">
                    <?php foreach ($zone->getEquipment($db) as $item) { ?>
                        <li><?php output_equipment_card($item, $isAdmin); ?></li>
                    <?php } ?>
                    <?php if ($isAdmin) { ?>
                        <li><article class="class-card add-equipment-card">
                            <div class="add-placeholder">
                                <div class="circle">
                                    <i class="ti ti-plus" aria-hidden="true"></i>
                                </div>
                                <h3>Add Equipment</h3>
                            </div>
                            <div class="body">
                                <form class="edit create" action="../api/api_equipment.php" method="post">
                                    <input type="hidden" name="_method" value="POST">
                                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                    <input type="hidden" name="zone_id" value="<?= $zone->id ?>">
                                    <div class="picture">
                                        <label for="picture-new-<?= $zone->id ?>">
                                            <span class="placeholder">
                                                <i class="ti ti-photo" aria-hidden="true"></i> Upload equipment image
                                            </span>
                                        </label>
                                        <input type="file" id="picture-new-<?= $zone->id ?>" name="picture" accept="image/*" style="display:none">
                                    </div>
                                    <div class="group">
                                        <label for="name-new-<?= $zone->id ?>">Name</label>
                                        <input type="text" id="name-new-<?= $zone->id ?>" name="name" placeholder="Equipment name" required>
                                    </div>
                                    <div class="group">
                                        <label for="description-new-<?= $zone->id ?>">Description</label>
                                        <textarea id="description-new-<?= $zone->id ?>" name="description" placeholder="Description"></textarea>
                                    </div>
                                    <div class="group">
                                        <label for="quantity-new-<?= $zone->id ?>">Quantity</label>
                                        <input type="number" id="quantity-new-<?= $zone->id ?>" name="quantity" min="0" value="1" required>
                                    </div>
                                    <footer>
                                        <button type="button" class="btn secondary cancel-btn">Cancel</button>
                                        <button type="submit" class="btn primary">Save</button>
                                    </footer>
                                </form>
                            </div>
                        </article></li>
                    <?php } ?>
                </ul>
            </section>
        <?php } ?>
    </main>
<?php } ?>

<?php function output_equipment_card($item, $isAdmin) { ?>
    <article class="class-card <?= $item->quantity === 0 ? 'out-of-stock' : '' ?>" data-id="<?= $item->id ?>">
        <div class="thumbnail">
            <?php $img = getEquipmentImage($item->id); ?>
            <?php if ($img): ?>
                <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($item->name) ?>">
            <?php else: ?>
                <i class="ti ti-dumbbell"></i>
            <?php endif; ?>
        </div>
        <div class="body">

            <div class="view">
                <h3 class="title"><?= htmlspecialchars($item->name) ?></h3>
                <p class="description"><?= htmlspecialchars($item->description) ?></p>
                <footer>
                    <span class="quantity"><?= $item->quantity ?> available</span>
                    <?php if ($isAdmin) { ?>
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
                    <?php } ?>
                </footer>
            </div>

            <?php if ($isAdmin) { ?>
                <form class="edit" action="../api/api_equipment.php" method="post">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                    <input type="hidden" name="id" value="<?= $item->id ?>">
                    <div class="picture">
                        <?php $img = getEquipmentImage($item->id); ?>
                        <label for="picture-<?= $item->id ?>" class="<?= $img ? 'has-preview' : '' ?>"
                            <?php if ($img): ?>
                                style="background-image: url('<?= htmlspecialchars($img) ?>');"
                            <?php endif; ?>>
                            <span class="placeholder">
                                <i class="ti ti-photo" aria-hidden="true"></i> Upload equipment image
                            </span>
                        </label>
                        <input type="file" id="picture-<?= $item->id ?>" name="picture" accept="image/*" style="display:none">
                    </div>
                    <div class="group">
                        <label for="name-<?= $item->id ?>">Name</label>
                        <input type="text" id="name-<?= $item->id ?>" name="name" value="<?= htmlspecialchars($item->name) ?>" required>
                    </div>
                    <div class="group">
                        <label for="description-<?= $item->id ?>">Description</label>
                        <textarea id="description-<?= $item->id ?>" name="description"><?= htmlspecialchars($item->description) ?></textarea>
                    </div>
                    <div class="group">
                        <label for="quantity-<?= $item->id ?>">Quantity</label>
                        <input type="number" id="quantity-<?= $item->id ?>" name="quantity" min="0" value="<?= $item->quantity ?>" required>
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
