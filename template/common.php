<?php 
  function start_html($head_name) {
  output_head($head_name);
?>
  <body>
<?php 
  output_header();
}

function output_head($head_name) { 
?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?=$head_name?></title>
        <link rel="stylesheet" href="../css/style.css">
    </head>
<?php
}

function output_header() {
  $loggedIn = isset($_SESSION['username']);
?>
  <header>
    <nav>
      <a href="#" class="logo">PHOENIXFORCE</a>

      <input type="checkbox" id="nav-toggle">
      <label for="nav-toggle" class="toggle"></label>

      <ul>
        <li><a href="classes.php" class="active">Classes</a></li>
        <li><a href="#">Trainers</a></li>
        <li><a href="#">Equipment</a></li>
        <?php if (!$loggedIn) { ?>
          <li><a href="register.php" class="register mobile">Register</a></li>
        <?php } ?>
      </ul>

      <?php if ($loggedIn) { ?>
        <a href="profile.php" class="avatar-link">
          <img src="../../database/images/avatars/<?= $_SESSION['username'] ?>.jpg" alt="<?= $_SESSION['username'] ?>" class="avatar">
        </a>
      <?php } else { ?>
        <a href="register.php" class="btn primary register desktop">Register</a>
      <?php } ?>
    </nav>
  </header>
<?php
}

function output_footer() {
?>
  <footer>
    <p>&copy; PHOENIXFORCE</p>
  </footer>
<?php
}

function end_html() {
  output_footer();
?>
  </body>
  </html>
<?php
}
?>