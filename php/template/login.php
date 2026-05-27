<?php function output_login() { ?>
    <main>
        <header>
            <h1>Log In</h1>
            <p>Welcome back to PhoenixForce.</p>
        </header>

        <?php output_login_form(); ?>
    </main>
<?php } ?>

<?php function output_login_form() { ?>
    <form class="login col2" action="../api/api_auth.php" method="post">
        <input type="hidden" name="post_action" value="login">
        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
        <div class="group col2">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="anacastro" required>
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

        <button type="submit" class="btn primary col2">Log In</button>
    </form>
<?php } ?>