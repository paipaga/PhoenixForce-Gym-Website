<?php function output_main() { ?>
    <main>
        <?php output_hero(); ?>
        <?php output_zones(); ?>
        <?php output_room(); ?>
        <?php output_main_javascript(); ?>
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
        
        <a href="register.php" class="btn terciary">Join Now</a>
    </div>
<?php } ?>

<?php function output_zones() { ?>
    <div class="training-zones">
        <h1>PHOENIXFORCE Training Zones</h1>
        <div class="wrapper">
            <button class="slider-btn prev" aria-label="Previous zone"><</button>
            <section class="card-grid">
                <article class="class-card">
                    <div class="thumbnail">
                        <img src="../database/images/zones/booty.jpg" alt="picture">
                    </div>
                    <div class="body">
                        <h2 class="title">Booty</h2>

                        <ul class="info">
                            <li>Glutes</li>
                            <li>Back leg</li>
                        </ul>

                        <p class="description">
                            Celebrate your feminine shape! In this area, you'll find equipment
                            specially designed to tone the muscles that define
                            the female silhouette - with machines like the Climber and Booty Builder, you have
                            everything you need to strengthen
                            your core, glutes, and legs.
                        </p>

                    </div>
                </article>
                <article class="class-card">
                    <div class="thumbnail">
                        <img src="../database/images/zones/core.jpg" alt="picture">
                    </div>
                    <div class="body">
                        <h2 class="title">Core</h2>
                        <ul class="info">
                            <li>Abs</li>
                            <li>Lumbar Muscle</li>
                        </ul>
                        <p class="description">
                            Core Training is about much more than just a six-pack. It is the
                            foundation of your entire physical performance. A
                            strong core acts as the central link in a chain connecting your upper and lower body,
                            ensuring every movement you make
                            is powerful, stable, and efficient.
                        </p>
                    </div>
                </article>
                <article class="class-card">
                    <div class="thumbnail">
                        <img src="../database/images/zones/power.jpg" alt="picture">
                    </div>
                    <div class="body">
                        <h2 class="title">Power</h2>
                        <ul class="info">
                            <li>All body</li>
                        </ul>
                        <p class="description">
                            As they say, “No Pain, No Gain” - this is the training zone for
                            heavier loads and broader muscle groups, equipped with
                            plate-loaded machines, benches, dumbbells, and multi-stations.
                        </p>
                    </div>
                </article>
                <article class="class-card">
                    <div class="thumbnail">
                        <img src="../database/images/zones/cables.jpg" alt="picture">
                    </div>
                    <div class="body">
                        <h2 class="title">Cables</h2>
                        <ul class="info">
                            <li>All body</li>
                        </ul>
                        <p class="description">
                            Your body is a powerful machine - here you'll find equipment where
                            it's your body that controls and defines the
                            strength, rhythm, and intensity of the workout.
                        </p>
                    </div>
                </article>
                <article class="class-card">
                    <div class="thumbnail">
                        <img src="../database/images/zones/cardio.jpg" alt="picture">
                    </div>
                    <div class="body">
                        <h2 class="title">Cardio</h2>
                        <ul class="info">
                            <li>All body</li>
                            <li>Resistance</li>
                        </ul>
                        <p class="description">
                            Run without limits or cycle as far as your motivation takes you - in this
                            area, you'll find everything you need for your
                            cardio workout, from treadmills to ellipticals, including upright and recumbent bikes.
                        </p>
                    </div>
                </article>
            </section>
            <button class="slider-btn next" aria-label="Next zone">></button>
        </div>
    </div>
<?php } ?>

<?php function output_room() { ?>
    <div class="gym-room">
        <h1>Our spaces</h1>
        <p>PHOENIXFORCE give you the tools to success!</p>
        <ul>
            <li id="cardio"><img src="../database/images/equipment/cardio.jpg" alt="picture"></li>
            <li id="muscle"><img src="../database/images/equipment/muscle.jpg" alt="picture"></li>
            <li id="free-weight"><img src="../database/images/equipment/free-weight.jpg" alt="picture"></li>
            <li id="carpet"><img src="../database/images/equipment/carpet.jpg" alt="picture"></li>
        </ul>
    </div>
<?php } ?>



<?php function output_main_javascript() { ?>
    <script>
        const zoneContainer = document.querySelector('.training-zones .card-grid');
        const prevBtn = document.querySelector('.slider-btn.prev');
        const nextBtn = document.querySelector('.slider-btn.next');

        if (zoneContainer && prevBtn && nextBtn) {
            const updateScroll = () => {
                const card = zoneContainer.querySelector('.class-card');
                const gap = parseFloat(getComputedStyle(zoneContainer).gap) || 24;
                const cardWidth = card ? card.offsetWidth : 0;
                return cardWidth + gap;
            };

            nextBtn.addEventListener('click', () => {
                const amount = updateScroll();
                zoneContainer.scrollBy({ left: amount, behavior: 'smooth' });
            });

            prevBtn.addEventListener('click', () => {
                const amount = updateScroll();
                zoneContainer.scrollBy({ left: -amount, behavior: 'smooth' });
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            const slides = document.querySelectorAll('.gym-room ul li');
            let currentSlide = 0;

            slides[currentSlide].classList.add('active');

            function nextSlide() {
                slides[currentSlide].classList.remove('active');
                currentSlide = (currentSlide + 1) % slides.length;
                slides[currentSlide].classList.add('active');
            }
            setInterval(nextSlide, 5000);
        });
    </script>
    
<?php } ?>