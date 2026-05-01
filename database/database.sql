CREATE TABLE users (
    username VARCHAR PRIMARY KEY,
    name VARCHAR NOT NULL,
    birthday DATE NOT NULL,
    email VARCHAR NOT NULL UNIQUE,
    phone VARCHAR NOT NULL,
    password VARCHAR NOT NULL,
    adm INT NOT NULL DEFAULT 0,
    CHECK (adm IN (0, 1))
);

CREATE TABLE categories (
    name VARCHAR PRIMARY KEY
);

CREATE TABLE trainers (
    username VARCHAR PRIMARY KEY,
    bio TEXT NOT NULL,
    FOREIGN KEY (username) REFERENCES users(username) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
);

CREATE TABLE trainer_specializations (
    trainer_username VARCHAR,
    category_name VARCHAR,
    PRIMARY KEY (trainer_username, category_name),
    FOREIGN KEY (trainer_username) REFERENCES trainers(username) 
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (category_name) REFERENCES categories(name) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
);

CREATE TABLE classes (
    name VARCHAR PRIMARY KEY,
    trainer VARCHAR NOT NULL,
    image VARCHAR,
    duration INT NOT NULL,
    capacity INT NOT NULL,
    description_short VARCHAR NOT NULL,
    description_long TEXT NOT NULL,
    difficulty VARCHAR NOT NULL,
    FOREIGN KEY (trainer) REFERENCES trainers(username) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CHECK (difficulty IN ('beginner', 'intermediate', 'advanced'))
);

CREATE TABLE class_categories (
    class_name VARCHAR,
    category_name VARCHAR,
    PRIMARY KEY (class_name, category_name),
    FOREIGN KEY (class_name) REFERENCES classes(name) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    FOREIGN KEY (category_name) REFERENCES categories(name) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
);

CREATE TABLE class_schedule (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    class_name VARCHAR NOT NULL,
    day VARCHAR NOT NULL,
    start_time VARCHAR NOT NULL,
    FOREIGN KEY (class_name) REFERENCES classes(name) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CHECK (day IN ('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'))
);

CREATE TABLE class_instances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    schedule_id INTEGER,
    instance_date DATE NOT NULL,
    spots_left INT,
    FOREIGN KEY (schedule_id) REFERENCES class_schedule(id) 
        ON DELETE CASCADE 
);

CREATE TABLE enrollments (
    username VARCHAR,
    instance_id INTEGER,
    enrolled_at DATETIME NOT NULL,
    PRIMARY KEY (username, instance_id),
    FOREIGN KEY (username) REFERENCES users(username)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (instance_id) REFERENCES class_instances(id)
        ON DELETE CASCADE
);

CREATE TRIGGER auto_fill_spots
AFTER INSERT ON class_instances
FOR EACH ROW
WHEN NEW.spots_left IS NULL
BEGIN
    UPDATE class_instances
    SET spots_left = (
        SELECT c.capacity 
        FROM classes c
        JOIN class_schedule cs ON c.name = cs.class_name
        WHERE cs.id = NEW.schedule_id
    )
    WHERE id = NEW.id;
END;

CREATE TRIGGER restore_spot
AFTER DELETE ON enrollments
BEGIN
    UPDATE class_instances
    SET spots_left = spots_left + 1
    WHERE id = OLD.instance_id;
END;

CREATE TRIGGER decrement_spot
AFTER INSERT ON enrollments
BEGIN
    UPDATE class_instances
    SET spots_left = spots_left - 1
    WHERE id = NEW.instance_id;
END;

INSERT INTO users (username, name, birthday, email, phone, password, adm) VALUES
    ('joaosilva', 'João Silva', '1988-03-12','joao@phoenixforce.pt', '+351 912 111 111', '7110eda4d09e062aa5e4a390b0a572ac0d2c0220', 0),
    ('anamartins', 'Ana Martins', '1992-07-24', 'ana@phoenixforce.pt', '+351 912 222 222', '7110eda4d09e062aa5e4a390b0a572ac0d2c0220', 0),
    ('ruifonseca', 'Rui Fonseca', '1990-11-05', 'rui@phoenixforce.pt', '+351 912 333 333', '7110eda4d09e062aa5e4a390b0a572ac0d2c0220', 0),
    ('carlosneves', 'Carlos Neves', '1985-01-30', 'carlos@phoenixforce.pt', '+351 912 444 444', '7110eda4d09e062aa5e4a390b0a572ac0d2c0220', 0),
    ('inescosta', 'Inês Costa', '1995-09-18', 'ines@phoenixforce.pt', '+351 912 555 555', '7110eda4d09e062aa5e4a390b0a572ac0d2c0220', 0),
    ('tiagolemos', 'Tiago Lemos', '1987-04-22', 'tiago@phoenixforce.pt', '+351 912 666 666', '7110eda4d09e062aa5e4a390b0a572ac0d2c0220', 0);

INSERT INTO categories (name) VALUES 
    ('cardio'), 
    ('strength'), 
    ('mindfulness'), 
    ('combat');

INSERT INTO trainers (username, bio) VALUES
    ('joaosilva', 'João has over 10 years of experience in high-intensity training.'),
    ('anamartins', 'Ana is a certified yoga instructor with a background in mindfulness.'),
    ('ruifonseca', 'Rui is a former competitive cyclist turned indoor cycling coach.'),
    ('carlosneves', 'Carlos competed in amateur boxing before transitioning to fitness.'),
    ('inescosta', 'Inês specialises in rehabilitation pilates and postural correction.'),
    ('tiagolemos', 'Tiago is a CrossFit Level 2 trainer with a passion for functional movement.');

INSERT INTO trainer_specializations (trainer_username, category_name) VALUES
    ('joaosilva', 'cardio'),
    ('anamartins', 'mindfulness'),
    ('ruifonseca', 'cardio'),
    ('carlosneves', 'combat'),
    ('inescosta', 'mindfulness'),
    ('tiagolemos', 'strength'),
    ('tiagolemos', 'cardio');

INSERT INTO classes (name, trainer, image, duration, capacity, description_short, description_long, difficulty) VALUES
    ('HIIT Burn', 'joaosilva', 'hiit.jpg', 45, 10, 'High-intensity intervals to maximise calorie burn.', 'High-intensity interval training alternates between intense bursts of activity and short periods of rest. This class is designed to push your cardiovascular limits and maximise metabolic rate.', 'advanced'),
    ('Morning Yoga', 'anamartins', 'yoga.jpg', 60, 15, 'Gentle flow to improve flexibility and mental clarity.', 'Start your day with a calming yoga session focused on deep breathing, stretching, and mindful movement to help you feel centered and energized for the day ahead.', 'beginner'),
    ('Power Cycling', 'ruifonseca', 'cycling.jpg', 50, 20, 'Indoor cycling with resistance challenges.', 'An intense indoor cycling session set to rhythmic music. You will face varying resistance levels simulating hill climbs, sprints, and interval training to boost endurance.', 'intermediate'),
    ('Boxing Fit', 'carlosneves', 'box.jpg', 55, 12, 'Bag work to build power, speed and endurance.', 'A high-energy boxing-inspired class combining bag work and technical combinations. Excellent for stress relief, coordination, and full-body conditioning.', 'intermediate'),
    ('Core Pilates', 'inescosta', 'pilates.jpg', 45, 12, 'Low-impact movements targeting core and posture.', 'Controlled movements that strengthen the deep core muscles, improve posture, and increase body awareness. This session focuses on alignment and stability.', 'beginner'),
    ('CrossFit WOD', 'tiagolemos', 'crossfit.jpg', 60, 8, 'Daily workout combining weightlifting and cardio.', 'The Workout of the Day combines functional movements from weightlifting, gymnastics, and high-intensity cardio. Every session is different to keep your body constantly challenged.', 'advanced');

INSERT INTO class_categories (class_name, category_name) VALUES
    ('HIIT Burn', 'cardio'),
    ('Morning Yoga', 'mindfulness'),
    ('Power Cycling', 'cardio'),
    ('Boxing Fit', 'combat'),
    ('Boxing Fit', 'cardio'),
    ('Core Pilates', 'mindfulness'),
    ('CrossFit WOD', 'strength'),
    ('CrossFit WOD', 'cardio');

INSERT INTO class_schedule (class_name, day, start_time) VALUES
    ('HIIT Burn', 'monday', '07:00'),
    ('HIIT Burn', 'wednesday', '07:00'),
    ('HIIT Burn', 'friday', '07:00'),
    ('Morning Yoga', 'monday', '08:00'),
    ('Morning Yoga', 'tuesday', '08:00'),
    ('Morning Yoga', 'thursday', '08:00'),
    ('Morning Yoga', 'saturday', '09:00'),
    ('Power Cycling', 'tuesday', '18:00'),
    ('Power Cycling', 'thursday', '18:00'),
    ('Power Cycling', 'saturday', '10:00'),
    ('Boxing Fit', 'monday', '19:00'),
    ('Boxing Fit', 'wednesday', '19:00'),
    ('Boxing Fit', 'friday', '19:00'),
    ('Core Pilates', 'tuesday', '10:00'),
    ('Core Pilates', 'thursday', '10:00'),
    ('Core Pilates', 'saturday', '11:00'),
    ('CrossFit WOD', 'monday', '06:00'),
    ('CrossFit WOD', 'wednesday', '06:00'),
    ('CrossFit WOD', 'friday', '06:00');