<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Classes</title>
  <link rel="stylesheet" href="../css/style.css">
</head>

<body>
  <header>
    <nav>
      <a href="#" class="logo">PHOENIXFORCE</a>

      <input type="checkbox" id="nav-toggle">
      <label for="nav-toggle" class="toggle"></label>

      <ul>
        <li><a href="classes.html" class="active">Classes</a></li>
        <li><a href="#">Trainers</a></li>
        <li><a href="#">Equipment</a></li>
        <li><a href="register.html" class="register mobile">Register</a></li>
      </ul>

      <a href="register.html" class="btn primary register desktop">Register</a>
    </nav>
  </header>

  <main>
    <header>
      <h1>Available classes</h1>
      <p>Choose from our wide range of classes designed for every fitness level.</p>
    </header>

    <section class="filter classes">
      <input type="checkbox" id="filter-toggle">

      <label for="filter-toggle" class="toggle">
        <span>Filters</span>
        <span class="arrow">▼</span>
      </label>

      <div class="body">
        <select id="category">
            <option value="all">Any Category</option>
            
            <?php 
                require_once('../database/connection.php');
                $db = getDatabaseConnection();

                $stmt = $db->prepare('SELECT * FROM categories');
                
                $stmt->execute();
                $categories = $stmt->fetchAll();
            ?>

            <?php foreach ($categories as $category) { ?>
                <option value="<?= $category['name'] ?>"> <?= ucfirst($category['name']) ?> </option>
            <?php } ?>
        </select>

        <select id="trainer">
            <option value="all">Any Trainer</option>
            <?php 
                require_once('../database/connection.php');
                $db = getDatabaseConnection();

                $stmt = $db->prepare('SELECT * FROM trainers 
                                    JOIN users USING (username)');
                
                $stmt->execute();
                $trainers = $stmt->fetchAll();
            ?>

            <?php foreach ($trainers as $trainer) { ?>
                <option value="<?= $trainer['username'] ?>"> <?= $trainer['name'] ?> </option>
            <?php } ?>
        </select>

        <select id="day">
          <option value="all">Any Day</option>
          <option value="monday">Monday</option>
          <option value="tuesday">Tuesday</option>
          <option value="wednesday">Wednesday</option>
          <option value="thursday">Thursday</option>
          <option value="friday">Friday</option>
          <option value="saturday">Saturday</option>
        </select>

        <select id="time">
          <option value="all">Any Time</option>
          <option value="morning">Morning (06:00-12:00)</option>
          <option value="afternoon">Afternoon (12:00-18:00)</option>
          <option value="evening">Evening (18:00-22:00)</option>
        </select>
      </div>
    </section>

    <section class="card-grid">
      <?php 
        require_once('../database/connection.php');
        $db = getDatabaseConnection();

        $days = ['monday' => 0, 'tuesday' => 1, 'wednesday' => 2, 'thursday' => 3, 
         'friday' => 4, 'saturday' => 5, 'sunday' => 6];

        $current_day = strtolower(date('l'));
        $current_time = date('H:i');
        $current_day_num = $days[$current_day];
        
        $stmt = $db->prepare('SELECT classes.name AS class_name, classes.trainer, classes.duration, 
                                    classes.capacity, classes.description_short, classes.description_long, 
                                    classes.difficulty, users.name AS trainer_name,
                                    class_schedule.spots_left, class_schedule.day, class_schedule.start_time
                              FROM classes
                              JOIN users ON users.username = classes.trainer
                              JOIN class_schedule ON class_schedule.class_name = classes.name
                              WHERE class_schedule.id = (
                                SELECT id FROM class_schedule cs2
                                WHERE cs2.class_name = classes.name
                                  AND NOT (cs2.day = :day AND cs2.start_time <= :time)
                                ORDER BY
                                  (CASE cs2.day
                                    WHEN "monday" THEN 0 WHEN "tuesday" THEN 1 WHEN "wednesday" THEN 2
                                    WHEN "thursday" THEN 3 WHEN "friday" THEN 4 WHEN "saturday" THEN 5
                                    WHEN "sunday" THEN 6
                                  END - :day_num + 7) % 7 ASC,
                                  cs2.start_time ASC
                                LIMIT 1
                              )
                              GROUP BY classes.name');

        $stmt->execute([':day' => $current_day, ':time' => $current_time, ':day_num' => $current_day_num]);
        $classes = $stmt->fetchAll();
      ?>

      <?php foreach ($classes as $class) { ?>
        <article class="class-card">
          <div class="thumbnail">
            <img src="../assets/images/hiit.png" alt="picture">
            <span class="badge <?= $class['difficulty'] ?>"><?= ucfirst($class['difficulty']) ?></span>
          </div>

          <div class="body">
            <h2 class="title"><?= $class['class_name'] ?></h2>

            <ul class="info">
              <li><?= $class['duration'] ?></li>
              <li><?= $class['trainer_name'] ?></li>
            </ul>

            <p class="description"><?= $class['description_short'] ?></p>

            <footer>
              <span class="spots"><?= $class['spots_left'] ?></span>
              <a href="class.html" class="btn secondary">Enroll</a>
            </footer>
          </div>
        </article>
      <?php } ?>
    </section>
  </main>

  <footer>
    <p>&copy; PHOENIXFORCE</p>
  </footer>
</body>

</html>