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
    <main>
        <header>
            <h1>Equipment</h1>
            <p>Discover the equipment available in each of our training zones.</p>
        </header>

        <?php foreach ($zones as $zone) { ?>
            <header id="zone-<?= $zone->id ?>">
                <h1><?= htmlspecialchars($zone->zone_name) ?></h1>
                <p><?= htmlspecialchars($zone->description) ?></p>
            </header>
            <div class="card-grid">
                <?php foreach ($zone->getEquipment($db) as $item) {
                    output_equipment_card($item, $isAdmin);
                } ?>
                <?php if ($isAdmin) { ?>
                    <article class="class-card add-equipment-card">
                        <div class="add-placeholder">
                            <div class="circle">
                                <i class="ti ti-plus"></i>
                            </div>
                            <h2>Add Equipment</h2>
                        </div>
                        <div class="body">
                            <form class="eq-edit eq-create" action="../api/api_equipment.php" method="post">
                                <input type="hidden" name="_method" value="POST">
                                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                <input type="hidden" name="zone_id" value="<?= $zone->id ?>">
                                <div class="create-thumb">
                                    <label for="equipic-new-<?= $zone->id ?>" class="create-thumb-label">
                                        <span class="placeholder">
                                            <i class="ti ti-photo"></i> Upload equipment image
                                        </span>
                                    </label>
                                    <input type="file" id="equipic-new-<?= $zone->id ?>" name="equipic" accept="image/*" style="display:none">
                                </div>
                                <div class="group">
                                    <label>Name</label>
                                    <input type="text" name="name" placeholder="Equipment name" required>
                                </div>
                                <div class="group">
                                    <label>Description</label>
                                    <textarea name="description" placeholder="Description"></textarea>
                                </div>
                                <div class="group">
                                    <label>Quantity</label>
                                    <input type="number" name="quantity" min="0" value="1" required>
                                </div>
                                <footer>
                                    <button type="button" class="btn secondary eq-cancel-btn">Cancel</button>
                                    <button type="submit" class="btn primary">Save</button>
                                </footer>
                            </form>
                        </div>
                    </article>
                <?php } ?>
            </div>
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

            <div class="eq-view">
                <h2 class="title"><?= htmlspecialchars($item->name) ?></h2>
                <p class="description"><?= htmlspecialchars($item->description) ?></p>
                <footer>
                    <span class="eq-qty"><?= $item->quantity ?> available</span>
                    <?php if ($isAdmin) { ?>
                        <div class="kebab">
                            <button type="button" class="toggle" data-hamburguer>
                                <i class="ti ti-dots-vertical"></i>
                                <i class="ti ti-x"></i>
                            </button>
                            <div class="dropdown menu">
                                <button type="button" class="item eq-edit-btn">
                                    <i class="ti ti-pencil"></i> Edit
                                </button>
                                <button type="button" class="item danger eq-delete-btn">
                                    <i class="ti ti-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    <?php } ?>
                </footer>
            </div>

            <?php if ($isAdmin) { ?>
                <form class="eq-edit" action="../api/api_equipment.php" method="post">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                    <input type="hidden" name="id" value="<?= $item->id ?>">
                    <div class="create-thumb">
                        <?php $img = getEquipmentImage($item->id); ?>
                        <label for="equipic-<?= $item->id ?>" class="create-thumb-label <?= $img ? 'has-preview' : '' ?>"
                            <?php if ($img): ?>
                                style="background-image: url('<?= htmlspecialchars($img) ?>');"
                            <?php endif; ?>>
                            <span class="placeholder">
                                <i class="ti ti-photo"></i> Upload equipment image
                            </span>
                        </label>
                        <input type="file" id="equipic-<?= $item->id ?>" name="equipic" accept="image/*" style="display:none">
                    </div>
                    <div class="group">
                        <label>Name</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($item->name) ?>" required>
                    </div>
                    <div class="group">
                        <label>Description</label>
                        <textarea name="description"><?= htmlspecialchars($item->description) ?></textarea>
                    </div>
                    <div class="group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" min="0" value="<?= $item->quantity ?>" required>
                    </div>
                    <footer>
                        <button type="button" class="btn secondary eq-cancel-btn">Cancel</button>
                        <button type="submit" class="btn primary">Save</button>
                    </footer>
                </form>
            <?php } ?>

        </div>
    </article>
<?php } ?>
