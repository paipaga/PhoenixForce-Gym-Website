# ltw12g08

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
