<?php require_once('helper/avatar.php'); ?>

<?php function output_trainers($trainers) { ?>
    <main>
        <header>
            <h1>Checkout our Trainers</h1>
            <p>They are here to help you to achieve sucess!</p>
        </header>

        <?php output_trainer_cards($trainers); ?>
    </main>
<?php } ?>

<?php function output_trainer_cards($trainers) { ?>
    <section class="card-grid">
        <?php foreach ($trainers as $trainer) {
            output_trainer_card($trainer);
        } ?>
    </section>
<?php } ?>

<?php function output_trainer_card($trainer) { ?>
    <section class="trainer-card info-box">
        <a href="profile.php?user_id=<?= $trainer['user_id'] ?>">
            <img src="<?= getAvatar($trainer['user_id']) ?>" alt="<?= $trainer['name'] ?>">
        </a>
        <h2><?= $trainer['name'] ?></h2>
        <p class="description"><?= $trainer['bio'] ?></p>
    </section>
<?php } ?>