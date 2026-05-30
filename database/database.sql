DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS class_instances;
DROP TABLE IF EXISTS class_schedule;
DROP TABLE IF EXISTS class_categories;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS trainer_specializations;
DROP TABLE IF EXISTS trainers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS gym_zones;
DROP TABLE IF EXISTS equipment;

DROP TRIGGER IF EXISTS auto_fill_spots;
DROP TRIGGER IF EXISTS restore_spot;
DROP TRIGGER IF EXISTS decrement_spot;

CREATE TABLE users (
    id TEXT PRIMARY KEY,
    username VARCHAR NOT NULL UNIQUE,
    name VARCHAR NOT NULL,
    birthday DATE NOT NULL,
    email VARCHAR NOT NULL UNIQUE,
    phone VARCHAR NOT NULL,
    password VARCHAR NOT NULL,
    is_admin INT NOT NULL DEFAULT 0,
    deleted INT NOT NULL DEFAULT 0,
    CHECK (is_admin IN (0, 1)),
    CHECK (deleted IN (0, 1))
);

CREATE TABLE categories (
    name VARCHAR PRIMARY KEY
);

CREATE TABLE trainers (
    user_id TEXT PRIMARY KEY,
    bio TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE trainer_specializations (
    user_id TEXT,
    category_name VARCHAR,
    PRIMARY KEY (user_id, category_name),
    FOREIGN KEY (user_id) REFERENCES trainers(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (category_name) REFERENCES categories(name)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE classes (
    id TEXT PRIMARY KEY,
    name VARCHAR NOT NULL UNIQUE,
    trainer_id TEXT NOT NULL,
    duration INT NOT NULL,
    capacity INT NOT NULL,
    summary VARCHAR NOT NULL,
    description TEXT NOT NULL,
    difficulty VARCHAR NOT NULL,
    FOREIGN KEY (trainer_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CHECK (difficulty IN ('beginner', 'intermediate', 'advanced'))
);

CREATE TABLE class_categories (
    class_id TEXT,
    category_name VARCHAR,
    PRIMARY KEY (class_id, category_name),
    FOREIGN KEY (class_id) REFERENCES classes(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (category_name) REFERENCES categories(name)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE class_schedule (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    class_id TEXT NOT NULL,
    weekday VARCHAR NOT NULL,
    start_time VARCHAR NOT NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CHECK (weekday IN ('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'))
);

CREATE TABLE class_instances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    class_id TEXT NOT NULL,
    instance_date DATE NOT NULL,
    trainer_id TEXT NOT NULL,
    start_time VARCHAR NOT NULL,
    duration INT NOT NULL,
    available_spots INT,
    UNIQUE (class_id, instance_date, start_time),
    FOREIGN KEY (class_id) REFERENCES classes(id)
        ON DELETE CASCADE,
    FOREIGN KEY (trainer_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE enrollments (
    user_id TEXT,
    instance_id INTEGER,
    enrolled_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, instance_id),
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (instance_id) REFERENCES class_instances(id)
        ON DELETE CASCADE
);

CREATE TABLE gym_zones (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE equipment (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    zone_id INTEGER NOT NULL,
    name VARCHAR NOT NULL UNIQUE,
    description TEXT,
    quantity INT NOT NULL DEFAULT 1,
    FOREIGN KEY (zone_id) REFERENCES gym_zones(id)
        ON DELETE CASCADE
);

CREATE TABLE messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sender_id TEXT NOT NULL,
    receiver_id TEXT NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    sender_deleted INT NOT NULL DEFAULT 0,
    receiver_deleted INT NOT NULL DEFAULT 0,
    FOREIGN KEY (sender_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    class_id TEXT NOT NULL,
    user_id TEXT NOT NULL,
    rating INT NOT NULL,
    comment TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE (class_id, user_id),
    FOREIGN KEY (class_id) REFERENCES classes(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CHECK (rating BETWEEN 1 AND 5)
);

CREATE TRIGGER auto_fill_spots
AFTER INSERT ON class_instances
FOR EACH ROW
WHEN NEW.available_spots IS NULL
BEGIN
    UPDATE class_instances
    SET available_spots = (
        SELECT capacity FROM classes WHERE id = NEW.class_id
    )
    WHERE id = NEW.id;
END;

CREATE TRIGGER restore_spot
AFTER DELETE ON enrollments
BEGIN
    UPDATE class_instances
    SET available_spots = available_spots + 1
    WHERE id = OLD.instance_id;
END;

CREATE TRIGGER decrement_spot
AFTER INSERT ON enrollments
BEGIN
    UPDATE class_instances
    SET available_spots = available_spots - 1
    WHERE id = NEW.instance_id;
END;

INSERT INTO users (id, username, name, birthday, email, phone, password, is_admin) VALUES
    ('c5b22446-519e-46ea-8f4c-e1366517b8c8', 'joaosilva',   'João Silva',   '1988-03-12', 'joao@phoenixforce.pt',   '+351 912 111 111', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 0),
    ('7187dcb3-a0e0-4c1a-8f6f-2bd2b6957c9a', 'anamartins',  'Ana Martins',  '1992-07-24', 'ana@phoenixforce.pt',    '+351 912 222 222', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 0),
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'ruifonseca',  'Rui Fonseca',  '1990-11-05', 'rui@phoenixforce.pt',    '+351 912 333 333', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 0),
    ('fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 'carlosneves', 'Carlos Neves', '1985-01-30', 'carlos@phoenixforce.pt', '+351 912 444 444', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 0),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'inescosta',   'Inês Costa',   '1995-09-18', 'ines@phoenixforce.pt',   '+351 912 555 555', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 0),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'tiagolemos',  'Tiago Lemos',  '1987-04-22', 'tiago@phoenixforce.pt',  '+351 912 666 666', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 0),
    ('00000000-0000-0000-0000-000000000001', 'castanheira',  'Vasco Castanheira',  '2006-11-07', 'vasco@phoenixforce.pt',  '+351 961 306 661', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 1),  
    ('00000000-0000-0000-0000-000000000002', 'paipaga',  'Zé Pacheco',  '2006-08-04', 'jose@phoenixforce.pt',  '+351 961 862 591', '$2y$10$8fJve8QII.aFzcqAtqKdaenHj6Xhp7edMkrTpnPfEwY.rq5QklSZ2', 1);

INSERT INTO categories (name) VALUES
    ('cardio'),
    ('strength'),
    ('mindfulness'),
    ('combat'),
    ('flexibility'),
    ('recovery'),
    ('calisthenics'),
    ('dance');

INSERT INTO trainers (user_id, bio) VALUES
    ('c5b22446-519e-46ea-8f4c-e1366517b8c8', 'João has over 10 years of experience in high-intensity training.'),
    ('7187dcb3-a0e0-4c1a-8f6f-2bd2b6957c9a', 'Ana is a certified yoga instructor with a background in mindfulness.'),
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'Rui is a former competitive cyclist turned indoor cycling coach.'),
    ('fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 'Carlos competed in amateur boxing before transitioning to fitness.'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'Inês specialises in rehabilitation pilates and postural correction.'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'Tiago is a CrossFit Level 2 trainer with a passion for functional movement.'),
    ('00000000-0000-0000-0000-000000000002', 'The goat!');

INSERT INTO trainer_specializations (user_id, category_name) VALUES
    ('c5b22446-519e-46ea-8f4c-e1366517b8c8', 'cardio'),
    ('7187dcb3-a0e0-4c1a-8f6f-2bd2b6957c9a', 'mindfulness'),
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'cardio'),
    ('fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 'combat'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'mindfulness'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'strength'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'cardio');

INSERT INTO classes (id, name, trainer_id, duration, capacity, summary, description, difficulty) VALUES
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'HIIT Burn',    'c5b22446-519e-46ea-8f4c-e1366517b8c8', 45, 10, 'High-intensity intervals to maximise calorie burn.',     'High-intensity interval training alternates between intense bursts of activity and short periods of rest. This class is designed to push your cardiovascular limits and maximise metabolic rate.', 'advanced'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'Morning Yoga', '7187dcb3-a0e0-4c1a-8f6f-2bd2b6957c9a', 60, 15, 'Gentle flow to improve flexibility and mental clarity.',  'Start your day with a calming yoga session focused on deep breathing, stretching, and mindful movement to help you feel centered and energized for the day ahead.', 'beginner'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'Power Cycling', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', 50, 20, 'Indoor cycling with resistance challenges.',              'An intense indoor cycling session set to rhythmic music. You will face varying resistance levels simulating hill climbs, sprints, and interval training to boost endurance.', 'intermediate'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'Boxing Fit',   'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 55, 12, 'Bag work to build power, speed and endurance.',           'A high-energy boxing-inspired class combining bag work and technical combinations. Excellent for stress relief, coordination, and full-body conditioning.', 'intermediate'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'Core Pilates', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 45, 12, 'Low-impact movements targeting core and posture.',        'Controlled movements that strengthen the deep core muscles, improve posture, and increase body awareness. This session focuses on alignment and stability.', 'beginner'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'CrossFit WOD', '5c53f5ab-7f39-4016-9694-f25c4c82673f', 60, 8,  'Daily workout combining weightlifting and cardio.',       'The Workout of the Day combines functional movements from weightlifting, gymnastics, and high-intensity cardio. Every session is different to keep your body constantly challenged.', 'advanced');

INSERT INTO class_categories (class_id, category_name) VALUES
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'cardio'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'mindfulness'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'cardio'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'combat'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'cardio'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'mindfulness'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'strength'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'cardio');

INSERT INTO class_schedule (class_id, weekday, start_time) VALUES
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'monday',    '07:00'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'wednesday', '07:00'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'friday',    '07:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'monday',    '08:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'tuesday',   '08:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'thursday',  '08:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'saturday',  '09:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'tuesday',   '18:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'thursday',  '18:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'saturday',  '10:00'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'monday',    '19:00'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'wednesday', '19:00'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'friday',    '19:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'tuesday',   '10:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'thursday',  '10:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'saturday',  '11:00'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'monday',    '06:00'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'wednesday', '06:00'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'friday',    '06:00');

INSERT INTO gym_zones (name, description) VALUES
    ('Booty',  'Celebrate your feminine shape! In this area, you''ll find equipment specially designed to tone the muscles that define the female silhouette - with machines like the Climber and Booty Builder, you have everything you need to strengthen your core, glutes, and legs.'),
    ('Core',   'Core Training is about much more than just a six-pack. It is the foundation of your entire physical performance. A strong core acts as the central link in a chain connecting your upper and lower body, ensuring every movement you make is powerful, stable, and efficient.'),
    ('Power',  'As they say, "No Pain, No Gain" - this is the training zone for heavier loads and broader muscle groups, equipped with plate-loaded machines, benches, dumbbells, and multi-stations.'),
    ('Cables', 'Your body is a powerful machine - here you''ll find equipment where it''s your body that controls and defines the strength, rhythm, and intensity of the workout.'),
    ('Cardio', 'Run without limits or cycle as far as your motivation takes you - in this area, you''ll find everything you need for your cardio workout, from treadmills to ellipticals, including upright and recumbent bikes.');

INSERT INTO equipment (zone_id, name, description, quantity) VALUES
    (1, 'Climber',           'Step-based machine that targets glutes and lower body with a climbing motion.',    2),
    (1, 'Booty Builder',     'Isolation machine designed to activate and strengthen the glute muscles.',         2),
    (1, 'Hip Abductor',      'Machine for targeting outer glutes and hip stabilisers.',                          2),
    (1, 'Hip Adductor',      'Machine for targeting inner thighs and groin muscles.',                            2),
    (2, 'Ab Crunch Machine', 'Guided resistance machine for isolating the abdominal muscles.',                   2),
    (2, 'Roman Chair',       'Hyperextension bench for lower back, glutes, and hamstrings.',                     2),
    (2, 'Captain Chair',     'Vertical knee raise station for abs and hip flexors.',                             2),
    (2, 'Yoga Mat',          'Non-slip mat for floor core exercises and stretching.',                           10),
    (3, 'Barbell',           'Standard Olympic barbell for compound lifts.',                                     6),
    (3, 'Dumbbell Set',      'Pairs ranging from 2 kg to 50 kg in 2 kg increments.',                            1),
    (3, 'Weight Bench',      'Adjustable flat/incline/decline bench for free weight exercises.',                 4),
    (3, 'Leg Press',         'Plate-loaded machine for quad, hamstring, and glute development.',                 2),
    (3, 'Leg Extension',     'Isolation machine targeting the quadriceps.',                                      2),
    (3, 'Leg Curl',          'Isolation machine targeting the hamstrings.',                                      2),
    (4, 'Cable Crossover',   'Dual-cable tower for a wide range of functional exercises.',                       2),
    (4, 'Lat Pulldown',      'Cable machine for back width and bicep development.',                              2),
    (4, 'Seated Row',        'Cable machine for mid-back thickness and rear delt work.',                         2),
    (4, 'Tricep Pushdown',   'Cable attachment station for tricep isolation exercises.',                         2),
    (5, 'Treadmill',         'Motorised running belt with adjustable speed and incline.',                        8),
    (5, 'Elliptical',        'Low-impact machine combining running and stair-climbing motion.',                  4),
    (5, 'Upright Bike',      'Upright cycling machine with resistance levels.',                                  4),
    (5, 'Recumbent Bike',    'Reclined cycling machine offering back support for lower-impact cardio.',          4);