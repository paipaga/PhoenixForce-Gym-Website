<?php function output_main() { ?>
    <main>
        <?php output_hero(); ?>
        <?php output_zones(); ?>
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

<?php function output_zones() { ?>
    <div class="training-zones">
        <h1>PHOENIXFORCE Training Zones</h1>
        <div class="wrapper">
            <button class="slider-btn prev" aria-label="Previous zone"><</button>
            <section class="card-grid">
                <?php output_zone_card('Booty', 'booty.jpg', ['Glutes', 'Back leg'],
                    "Celebrate your feminine shape! In this area, you'll find equipment
                    specially designed to tone the muscles that define
                    the female silhouette - with machines like the Climber and Booty Builder, you have
                    everything you need to strengthen
                    your core, glutes, and legs."); ?>
                <?php output_zone_card('Core', 'core.jpg', ['Abs', 'Lumbar Muscle'],
                    "Core Training is about much more than just a six-pack. It is the
                    foundation of your entire physical performance. A
                    strong core acts as the central link in a chain connecting your upper and lower body,
                    ensuring every movement you make
                    is powerful, stable, and efficient."); ?>
                <?php output_zone_card('Power', 'power.jpg', ['All body'],
                    "As they say, \"No Pain, No Gain\" - this is the training zone for
                    heavier loads and broader muscle groups, equipped with
                    plate-loaded machines, benches, dumbbells, and multi-stations."); ?>
                <?php output_zone_card('Cables', 'cables.jpg', ['All body'],
                    "Your body is a powerful machine - here you'll find equipment where
                    it's your body that controls and defines the
                    strength, rhythm, and intensity of the workout."); ?>
                <?php output_zone_card('Cardio', 'cardio.jpg', ['All body', 'Resistance'],
                    "Run without limits or cycle as far as your motivation takes you - in this
                    area, you'll find everything you need for your
                    cardio workout, from treadmills to ellipticals, including upright and recumbent bikes."); ?>
            </section>
            <button class="slider-btn next" aria-label="Next zone">></button>
        </div>
    </div>
<?php } ?>

<?php function output_zone_card($name, $img, $muscles, $description) { ?>
    <article class="class-card">
        <div class="thumbnail">
            <img src="../../database/images/zones/<?= $img ?>" alt="picture">
        </div>
        <div class="body">
            <h2 class="title"><?= $name ?></h2>
            <ul class="info">
                <?php foreach ($muscles as $muscle) { ?>
                    <li><?= $muscle ?></li>
                <?php } ?>
            </ul>
            <p class="description"><?= $description ?></p>
        </div>
    </article>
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
