<?php function output_main($zones) { ?>
    <main>
        <?php output_hero(); ?>
        <?php output_zones($zones); ?>
        <?php output_room(); ?>
    </main>
<?php } ?>

<?php function output_hero() { ?>
    <div class="hero">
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
    </div>
<?php } ?>

<?php function output_zones($zones) { ?>
    <div class="training-zones">
        <h1>PHOENIXFORCE Training Zones</h1>
        <div class="wrapper">
            <button class="slider-btn prev" aria-label="Previous zone"><</button>
            <section class="card-grid">
                <?php foreach ($zones as $zone) { ?>
                    <?php output_zone_card($zone); ?>
                <?php } ?>
            </section>
            <button class="slider-btn next" aria-label="Next zone">></button>
        </div>
    </div>
<?php } ?>

<?php function output_zone_card($zone) { ?>
    <a href="equipment.php#zone-<?= $zone->id ?>" class="class-card">
        <div class="thumbnail">
            <img src="../../database/images/zones/<?= strtolower($zone->zone_name) ?>.jpg" alt="<?= htmlspecialchars($zone->zone_name) ?>">
        </div>
        <div class="body">
            <h2 class="title"><?= htmlspecialchars($zone->zone_name) ?></h2>
            <p class="description"><?= htmlspecialchars($zone->description) ?></p>
        </div>
    </a>
<?php } ?>

<?php function output_room() { ?>
    <div class="gym-room">
        <h1>Our spaces</h1>
        <p>PHOENIXFORCE give you the tools to success!</p>
        <ul>
            <li id="cardio"><img src="../../database/images/equipment/cardio.jpg" alt="picture"></li>
            <li id="muscle"><img src="../../database/images/equipment/muscle.jpg" alt="picture"></li>
            <li id="free-weight"><img src="../../database/images/equipment/free-weight.jpg" alt="picture"></li>
            <li id="carpet"><img src="../../database/images/equipment/carpet.jpg" alt="picture"></li>
        </ul>
    </div>
<?php } ?>
