<?php function output_register() { ?>
    <main>
    <header>
      <h1>Create Account</h1>
      <p>Join PhoenixForce and start your fitness journey.</p>
    </header>

    <?php
        output_register_form();
    ?>
    </main>
    
    <?php
        output_register_javascript();
    ?>
<?php } ?>

<?php function output_register_form() { ?>
    <form class="register col2" action="actions/action_register.php" method="post" enctype="multipart/form-data">

      <div class="avatar group col2">
        <label for="profilepic">
          <span class="placeholder">📷 Upload photo</span>
          <span class="hint">JPG or PNG · max 2 MB</span>
        </label>
        <input type="file" id="profilepic" name="profilepic" required>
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
        <input type="email" id="email" name="email" placeholder="ana@example.com" required>
      </div>

      <div class="group col2">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn primary col2">Create Account</button>

    </form>
<?php } ?>

<?php function output_register_javascript() { ?>
    <script>
        document.querySelector('#profilepic').addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
            alert('Please select an image file.');
            this.value = '';
            return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
            const label = document.querySelector('form .avatar label');
            label.style.backgroundImage = `url(${e.target.result})`;
            label.style.backgroundSize = 'cover';
            label.style.backgroundPosition = 'center';
            label.querySelector('.placeholder').style.display = 'none';
            label.querySelector('.hint').style.display = 'none';
            };
            reader.readAsDataURL(file);
        });
    </script>

<?php } ?>