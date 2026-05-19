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
    <form class="login col2" action="../actions/action_login.php" method="post">
        <div class="group col2">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="anacastro" required>
        </div>

        <div class="group col2">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>

        <p class="error col2" style="display: none;"></p>

        <button type="submit" class="btn primary col2">Log In</button>
    </form>
<?php } ?>