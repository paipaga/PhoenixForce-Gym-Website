<?php 
    require_once('../utils/images.php'); 
    require_once('../../database/queries/user.class.php')
?>

<?php function start_html($head_name, $page = '') { ?>
    <?php output_head($head_name); ?>
    <body>
    <?php output_header($page); ?>
<?php } ?>

<?php function output_head($head_name) { ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="<?= $_SESSION['csrf'] ?? '' ?>">
        <title><?= $head_name ?></title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
        <link rel="stylesheet" href="../../css/style.css">
        <link rel="icon" type="image/x-icon" href="../../database/images/default/logo.jpg">
        <script src="../../javascript/script.js" defer></script>
    </head>
<?php } ?>

<?php function output_header($page = '') { ?>
	<?php
		$loggedIn = isset($_SESSION['user_id']);
        $isAdmin = $_SESSION['is_admin'] ?? false;
		$isRegister = $page === 'register';
	?>

	<header>
		<nav>
			<a href="main.php" class="logo">PHOENIXFORCE</a>
			<button type="button" class="toggle" data-hamburguer></button>
			<ul id="nav-menu">
				<li><a href="classes.php" <?= $page === 'classes' ? 'class="active"' : '' ?>>Classes</a></li>
				<?php if ($isAdmin) { ?>
				<li><a href="members.php" <?= $page === 'members' ? 'class="active"' : '' ?>>Members</a></li>
				<?php } ?>
				<?php if (!$isAdmin) { ?>
				<li><a href="members.php" <?= $page === 'members' ? 'class="active"' : '' ?>>Trainers</a></li>
				<?php } ?>
				<li><a href="equipment.php" <?= $page === 'equipment' ? 'class="active"' : '' ?>>Equipment</a></li>

				<?php if (!$loggedIn) { ?>
					<li><a href="<?= $isRegister ? 'login.php' : 'register.php' ?>" class="register mobile">
						<?= $isRegister ? 'Login' : 'Register' ?>
					</a></li>
				<?php } else {?>
                    <li>
                        <form action="../api/api_auth.php" method="post">
                            <input type="hidden" name="_method" value="DELETE">
                            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                            <button type="submit" class="logout mobile">Logout</button>
                        </form>
                    </li>
                <?php } ?>
			</ul>

		<?php if ($loggedIn) { ?>
			<div class="account-card" data-user-id="<?= $_SESSION['user_id'] ?>">
				<a href="profile.php?user_id=<?= urlencode($_SESSION['user_id']) ?>" class="link">
					<img src="<?= getAvatar($_SESSION['user_id']) ?>"
						alt="My Profile">
				</a>
				<form action="../api/api_auth.php" method="post">
                    <input type="hidden" name="_method" value="DELETE">
                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                    <button type="submit" class="logout">Logout</button>
                </form>
			</div>
		<?php } else { ?>
			<a href="<?= $isRegister ? 'login.php' : 'register.php' ?>" class="btn primary register desktop"> 
				<?= $isRegister ? 'Login' : 'Register' ?>
			</a>
		<?php } ?>
		</nav>
	</header>
<?php } ?>

<?php function output_footer() { ?>
    <footer>
        <p>&copy; PHOENIXFORCE</p>
    </footer>
<?php } ?>


<?php function end_html() { ?>
    <?php output_footer(); ?>
    </body>
    </html>
<?php } ?>