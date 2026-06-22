# PhoenixForce

## Features

**All users:**
- [X] Register a new account.
- [X] Log in and out.
- [X] Edit their profile, including name, username, password, and profile photo.

**Members:**
- [X] Browse the schedule of available fitness classes, filtering by type, trainer, day, or time.
- [X] Enroll in and cancel enrollment from upcoming classes, subject to capacity limits.
- [X] View trainer profiles, including their specializations and the classes they teach.
- [X] Check the current availability of equipment in the main training area.
- [X] Leave ratings and reviews for classes they have attended.

**Trainers:**
- [X] Manage their public profile, including bio, specializations, and certifications.
- [X] View the roster of members enrolled in their classes.
- [X] Track and manage their assigned class schedule.

**Admins:**
- [X] Manage members and trainers (create, update, and deactivate accounts).
- [X] Manage the class catalog (create, edit, and remove classes) and assign trainers to them.
- [X] Manage equipment in the main training area (add, update availability status, and remove items).
- [X] Elevate a user to admin status.
- [X] Oversee and ensure the smooth operation of the entire system.

**Extra:**
- [X] REST API (_method override due to limitations).
- [X] Message chat for scheduling private lessons.
- [X] Instances of a class generating automatically weekly.
- [X] User soft-delete (to preserve past instances information).
- [X] Trainers and admins can see past class instances for each class.

## Running

    sudo apt-get install php-gd (So the upload of images works correctly)

    sqlite3 database/database.db < database/database.sql
    php -S localhost:9000

## Credentials

- **Administrator:** admin/p4s5w0rd
- **Example Trainer:** carlos.mendes/1234
- **Example Member:** sofia.costa/1234

## Implementation details

### Architecture
- `index.php` redirects to `php/pages/main.php`, which bootstraps the app.
- The app is built with plain PHP, SQLite, HTML templates, CSS, and JavaScript.
- Database access is handled through PDO in `database/connection.php` and query classes under `database/queries/`.
- Each UI page has a corresponding PHP controller in `php/pages/` and a template in `php/template/`.
- AJAX and API operations are handled by endpoints in `php/api/` using `_method` overrides to support POST, PUT, DELETE, and GET semantics.

### Database structure
- Uses SQLite with schema defined in `database/database.sql`.
- Main tables:
  - `users`: stores account information, password hash, admin flags, and soft-delete state.
  - `categories`: class categories like Yoga, HIIT, Strength.
  - `trainers`: trainer profile data linked to a user.
  - `trainer_specializations`: many-to-many mapping between trainers and categories.
  - `classes`: class definitions with trainer assignment, capacity, duration, difficulty, summary, and description.
  - `class_categories`: class-category relationships.
  - `class_schedule`: weekly class schedule template (weekday + start time).
  - `class_instances`: generated class sessions with actual date, trainer, start time, duration, and available spots.
  - `enrollments`: member enrollments for class instances.
  - `gym_zones` and `equipment`: gym zone management and equipment inventory.
  - `messages`: private chat messages between users.
  - `reviews`: class ratings and comments tied to users.
- Triggers automatically manage enrollment spots:
  - `auto_fill_spots` sets available spots when a new class instance is created.
  - `decrement_spot` reduces spots after enrollment.
  - `restore_spot` increases spots when a member cancels enrollment.

### How it works
- Authentication
  - Login is handled by `php/api/api_auth.php` with password verification and session state.
  - Logout destroys the session and redirects to `main.php`.
  - CSRF protection is implemented using a token saved in `$_SESSION['csrf']` and verified on form submissions.
- User registration and profile management
  - `php/api/api_user.php` creates accounts, updates profiles, and supports admin-created accounts.
  - User profile photos are uploaded and stored in `database/images/users/`.
  - Profile editing includes validation for username, email, phone, and birthday.
- Classes and scheduling
  - `php/api/api_classes.php` enables admin management of classes and schedules.
  - Classes can be assigned categories and trainers.
  - Class instances are generated from weekly templates, allowing future sessions to be displayed and booked.
  - Capacity updates prevent reducing class size below the number of currently enrolled users.
- Enrollments
  - `php/api/api_enrollment.php` handles enrollments and cancellations.
  - Users cannot enroll in a class they train.
  - Available spots are returned after every enrollment action.
- Zones and equipment
  - `php/api/api_zone.php` allows admins to create, edit, and delete gym zones.
  - Zones can have images uploaded to `database/images/zones/`.
  - Deleting a zone is blocked while it still has equipment attached.
- Frontend behavior
  - `javascript/script.js` controls UI interactions like form submission, AJAX requests, image previews, popup confirmations, and slider navigation.
  - Templates use shared header/footer output from `php/template/common.tpl.php`.
  - Pages use HTML forms and `fetch()` requests to call API endpoints and update content dynamically.

### Images and assets
- User avatars: `database/images/users/`
- Class images: `database/images/classes/`
- Zone images: `database/images/zones/`
- Default app assets and page images: `database/images/default/`, `database/images/room/`

### Running locally
- PHP built-in server is supported from the project root.
- Ensure the `php-gd` extension is installed for image uploads.
- Initialize the database with the schema and seed data in `database/database.sql`.

### Notes
- The app is designed for a gym environment with member, trainer, and admin roles.
- Soft-delete is used for users so historical class data is preserved even when accounts are disabled.
