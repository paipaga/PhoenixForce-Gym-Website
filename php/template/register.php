<?php function output_register($isAdmin) { ?>
    <main>
		<header>
			<h1>Create Account</h1>
			<p><?= $isAdmin ? 'New gym, new lifestyle new member!' : 'Join PhoenixForce and start your fitness journey.' ?></p>
		</header>

		<?php output_register_form($isAdmin); ?>
    </main>
<?php } ?>

<?php function output_register_form($isAdmin) { ?>
    <form class="register col2" action="../actions/action_register.php" method="post" enctype="multipart/form-data">
		<div class="avatar group col2">
			<label for="profilepic">
				<span class="placeholder">📷 Upload photo</span>
				<span class="hint">JPG or PNG · max 2 MB</span>
			</label>
			<input type="file" id="profilepic" name="profilepic">
		</div>

		<div class="group">
			<label for="name">Full Name</label>
			<input type="text" id="name" name="name" placeholder="Ana Castro" required>
		</div>

		<div class="group">
			<label for="username">Username</label>
			<input type="text" id="username" name="username" placeholder="anacastro" required>
		</div>

		<div class="group">
			<label for="birthday">Date of Birth</label>
			<input type="date" id="birthday" name="birthday" required>
		</div>

		<div class="group">
			<label for="phone">Phone Number</label>
			<input type="tel" id="phone" name="phone" placeholder="+351 912 345 678" required>
		</div>

		<div class="group col2">
			<label for="email">Email</label>
			<input type="email" id="email" name="email" placeholder="example@phoenixforce.pt" required>
		</div>

		<div class="group col2">
			<label for="password">Password</label>
			<div class="password-wrapper">
				<input type="password" id="password" name="password" placeholder="••••••••" required>
				<button type="button" class="toggle-password" aria-label="Show password">
					<i class="ti ti-eye eye-icon"></i>
					<i class="ti ti-eye-off eye-off-icon" style="display:none"></i>
				</button>
			</div>
		</div>

		<?php if($isAdmin) { ?>
		<div class="group col2">
			<label class= "checkbox-label" for="isTrainer">
				Trainer<input type="checkbox" id="isTrainer" name="isTrainer">
			</label>
		</div>
		<?php } ?>

		<p class="error col2" style="display: none;"></p>

		<button type="submit" class="btn primary col2">Create Account</button>
    </form>
<?php } ?>
