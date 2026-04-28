<?php 

function start_html($head_name) {
  output_head($head_name);
  output_header();
?>
  <body>
<?php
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
?>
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