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

-- POPULATION

-- CATEGORIES
INSERT INTO categories (name) VALUES
    ('Yoga'),
    ('HIIT'),
    ('Strength'),
    ('Cardio'),
    ('Pilates'),
    ('Boxing'),
    ('Cycling'),
    ('Flexibility');

-- USERS
-- Admin (password: p4s5w0rd)
INSERT INTO users (id, username, name, birthday, email, phone, password, is_admin) VALUES
    ('f47ac10b-58cc-4372-a567-0e02b2c3d479', 'admin', 'Admin User', '1985-06-15', 'admin@phoenixforce.com', '912000000', '$2y$10$BwyxHoPNyMGLlsTt5eSOD.sS6zUUY2quKgy7xAv4nc2t1CJgQ49o2', 1);

-- Trainers (password: 1234)
INSERT INTO users (id, username, name, birthday, email, phone, password, is_admin) VALUES
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'carlos.mendes', 'Carlos Mendes', '1988-03-22', 'carlos@phoenixforce.com', '913000001', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'ana.lima',      'Ana Lima',      '1991-07-08', 'ana@phoenixforce.com',    '913000002', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'rui.santos',    'Rui Santos',    '1986-11-14', 'rui@phoenixforce.com',    '913000003', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'pedro.alves',   'Pedro Alves',   '1994-06-30', 'pedro@phoenixforce.com',  '913000004', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'marta.ribeiro', 'Marta Ribeiro', '1996-04-07', 'marta@phoenixforce.com',  '913000005', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'diogo.carvalho','Diogo Carvalho','1995-09-16', 'diogo@phoenixforce.com',  '913000006', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0);

-- Members (password: 1234)
INSERT INTO users (id, username, name, birthday, email, phone, password, is_admin) VALUES
    ('c5b22446-519e-46ea-8f4c-e1366517b8c8', 'sofia.costa',     'Sofia Costa',     '1995-04-18', 'sofia@mail.pt',     '914000001', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 'joao.ferreira',   'João Ferreira',   '1993-09-25', 'joao@mail.pt',      '914000002', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', 'maria.rodrigues', 'Maria Rodrigues', '1997-02-14', 'maria@mail.pt',     '914000003', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', 'laura.sousa',     'Laura Sousa',     '1998-11-05', 'laura@mail.pt',     '914000004', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('d0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', 'miguel.castro',   'Miguel Castro',   '1996-03-17', 'miguel@mail.pt',    '914000005', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', 'beatriz.pereira', 'Beatriz Pereira', '1999-08-22', 'beatriz@mail.pt',   '914000006', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', 'tiago.oliveira',  'Tiago Oliveira',  '1992-12-09', 'tiago@mail.pt',     '914000007', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', 'ines.martins',    'Inês Martins',    '2000-05-03', 'ines@mail.pt',      '914000008', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', 'goncalo.silva',   'Gonçalo Silva',   '1991-01-28', 'goncalo@mail.pt',   '914000009', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99', 'catarina.nunes',  'Catarina Nunes',  '1997-07-14', 'catarina@mail.pt',  '914000010', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('d1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', 'ricardo.lopes',   'Ricardo Lopes',   '1990-10-20', 'ricardo@mail.pt',   '914000011', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('a2eebc99-9c0b-4ef8-bb6d-6bb9bd380add', 'filipa.santos',   'Filipa Santos',   '1998-02-25', 'filipa@mail.pt',    '914000012', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', 'hugo.gomes',      'Hugo Gomes',      '1993-06-11', 'hugo@mail.pt',      '914000013', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('c2eebc99-9c0b-4ef8-bb6d-6bb9bd380aff', 'andreia.fonseca', 'Andreia Fonseca', '1994-08-30', 'andreia@mail.pt',   '914000014', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('d2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', 'nuno.correia',    'Nuno Correia',    '1989-03-04', 'nuno@mail.pt',      '914000015', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('e2eebc99-9c0b-4ef8-bb6d-6bb9bd380b22', 'vera.soares',     'Vera Soares',     '2001-11-19', 'vera@mail.pt',      '914000016', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0),
    ('f2eebc99-9c0b-4ef8-bb6d-6bb9bd380b33', 'bruno.tavares',   'Bruno Tavares',   '1992-07-08', 'bruno@mail.pt',     '914000017', '$2y$10$UQsTWXGyoHBpiuF4iuVz4.2s80qrCLQxy2gtu8kiv3OdUtfh1FLDO', 0);

-- TRAINERS
INSERT INTO trainers (user_id, bio) VALUES
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'Certified personal trainer with over 10 years of experience in strength training and high-intensity interval workouts. Passionate about helping members push their limits safely.'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'Yoga and Pilates instructor with a background in dance and physiotherapy. Specialises in mind-body connection, flexibility, and rehabilitation-based movement.'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'Competitive cyclist and boxing coach with a degree in Sports Science. Focuses on cardiovascular conditioning, endurance, and combat fitness.'),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'Former competitive powerlifter with a background in sports science. Specialises in periodised strength programming, compound lifts and body composition. Passionate about building real-world strength safely and systematically.'),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'Certified group fitness instructor with eight years of experience in dance-based and aerobic conditioning. Trained in Zumba, aerobics choreography and mobility work. Committed to making every session feel like a celebration.'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'Sports science graduate and certified CrossFit Level 2 coach with a focus on functional movement and metabolic conditioning. Has coached running clubs and team sports programmes alongside gym-based HIIT training.');

-- TRAINER SPECIALIZATIONS
INSERT INTO trainer_specializations (user_id, category_name) VALUES
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'HIIT'),
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'Strength'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'Yoga'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'Pilates'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'Flexibility'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'Cardio'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'Cycling'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'Boxing'),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'Strength'),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'HIIT'),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'Cardio'),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'Flexibility'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'HIIT'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'Cardio'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'Strength');

-- GYM ZONES
INSERT INTO gym_zones (name, description) VALUES
    ('Booty',  'Celebrate your feminine shape! In this area, you''ll find equipment specially designed to tone the muscles that define the female silhouette - with machines like the Climber and Booty Builder, you have everything you need to strengthen your core, glutes, and legs.'),
    ('Core',   'Core Training is about much more than just a six-pack. It is the foundation of your entire physical performance. A strong core acts as the central link in a chain connecting your upper and lower body, ensuring every movement you make is powerful, stable, and efficient.'),
    ('Power',  'As they say, "No Pain, No Gain" - this is the training zone for heavier loads and broader muscle groups, equipped with plate-loaded machines, benches, dumbbells, and multi-stations.'),
    ('Cables', 'Your body is a powerful machine - here you''ll find equipment where it''s your body that controls and defines the strength, rhythm, and intensity of the workout.'),
    ('Cardio', 'Run without limits or cycle as far as your motivation takes you - in this area, you''ll find everything you need for your cardio workout, from treadmills to ellipticals, including upright and recumbent bikes.');

-- EQUIPMENT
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

-- CLASSES
INSERT INTO classes (id, name, trainer_id, duration, capacity, summary, description, difficulty) VALUES
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c',
     'Yoga Flow',
     '5c53f5ab-7f39-4016-9694-f25c4c82673f',
     60, 15,
     'A dynamic flow class linking breath to movement for all levels.',
     'Yoga Flow guides you through a sequence of postures synchronised with conscious breathing. Each session opens with a gentle warm-up, progresses into standing and balancing poses, and closes with a restful Savasana. Suitable for complete beginners and experienced practitioners alike.',
     'beginner'),

    ('130b225d-402d-49f0-b39e-c4b75e58adf5',
     'HIIT Blast',
     '2ba703da-f2aa-4e36-b97b-4434afb9ad61',
     45, 20,
     'High-intensity intervals designed to torch calories and build explosive power.',
     'HIIT Blast alternates 40-second all-out work blocks with 20-second active recovery periods. Exercises rotate between plyometric jumps, kettlebell swings, burpees and sprints. Heart-rate monitors are recommended. Not suitable for participants with cardiovascular contraindications.',
     'advanced'),

    ('40dbe72a-71c4-459a-9124-97454b31d1b9',
     'Strength Foundations',
     '2ba703da-f2aa-4e36-b97b-4434afb9ad61',
     60, 15,
     'Learn proper technique on the fundamental lifts and build real strength.',
     'Strength Foundations teaches the squat, hip-hinge, push and pull patterns using barbells, dumbbells and bodyweight. Each session focuses on a primary compound lift followed by accessory work. Progressive overload is tracked session to session. Ideal for anyone new to resistance training or returning after injury.',
     'intermediate'),

    ('4535076f-8344-4ec7-a0bc-0548fe01f575',
     'Spin Cycling',
     '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209',
     45, 20,
     'Indoor cycling class set to motivating music with varying terrain profiles.',
     'Spin Cycling simulates road and hill cycling through instructor-led resistance and cadence changes. Sessions are structured as intervals, climbs and sprints. Clip-in shoes are available at reception. Hydration is essential — bring at least 750 ml of water.',
     'intermediate'),

    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3',
     'Pilates Core',
     '5c53f5ab-7f39-4016-9694-f25c4c82673f',
     60, 12,
     'Mat-based Pilates focused on deep core activation and postural alignment.',
     'Pilates Core uses precision movements drawn from the classical Pilates repertoire to strengthen the deep stabilisers of the spine and pelvis. Props such as resistance bands and small balls are used to vary load. The small class size ensures individual attention and safe alignment cues.',
     'beginner'),

    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e',
     'Boxing Cardio',
     '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209',
     60, 18,
     'Non-contact boxing drills and bag work for cardio, coordination and stress relief.',
     'Boxing Cardio combines technical punching combinations, footwork drills and heavy-bag rounds into a high-energy workout. No sparring involved. Wraps and gloves are provided. The session develops cardiovascular fitness, upper-body strength and agility while releasing endorphins.',
     'advanced'),

    ('aabbccdd-1122-4334-a556-778899aabbcc',
     'Zumba Dance',
     'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb',
     60, 20,
     'High-energy Latin dance fitness class that is fun for all levels.',
     'Zumba Dance fuses upbeat Latin and international rhythms with easy-to-follow choreography. No dance experience is needed — the goal is to move, smile and burn calories. Participants alternate between high and low-intensity moves throughout the hour, making it an excellent cardiovascular workout disguised as a party.',
     'beginner'),

    ('bbccddee-2233-4445-b667-8899aabbccdd',
     'Morning Run Club',
     'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc',
     45, 15,
     'Structured outdoor running session to build endurance and pace.',
     'Morning Run Club takes the workout outside for a guided group run with pacing, technique cues and route variety. Sessions target aerobic base-building at a conversational effort, with optional tempo intervals for those seeking more intensity. Routes are sent to participants the evening before. Running shoes required.',
     'intermediate'),

    ('ccddeeff-3344-4556-a778-99aabbccddee',
     'Heavy Lifting',
     'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22',
     60, 10,
     'Periodised barbell programme focused on the squat, deadlift and bench press.',
     'Heavy Lifting applies structured powerlifting methodology to a small-group class setting. Each four-week block follows a progressive overload cycle targeting the three main lifts. Technique, bracing and cue-based coaching are central. Participants track their own numbers from session to session. At least one year of lifting experience is strongly recommended.',
     'advanced'),

    ('ddeeff00-4455-4667-b889-aabbccddeeff',
     'Stretch & Recover',
     'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb',
     45, 15,
     'Guided deep-stretch session to reduce tension and support active recovery.',
     'Stretch & Recover combines static and dynamic stretching with foam rolling and myofascial release techniques. The session targets the most commonly tight areas — hips, hamstrings, thoracic spine and shoulders. Ideal after heavy training days or as a standalone session for those managing tightness or minor discomfort. Mats and foam rollers provided.',
     'beginner'),

    ('eeff0011-5566-4778-a99a-bbccddeeff00',
     'Functional HIIT',
     'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc',
     50, 12,
     'Full-body interval training using functional movement patterns and minimal kit.',
     'Functional HIIT applies high-intensity interval principles to movements drawn from everyday life: carries, pulls, pushes, jumps and rotations. Equipment is kept minimal — kettlebells, resistance bands and bodyweight — so the focus stays on movement quality under fatigue. Work-to-rest ratios vary each session to challenge different energy systems.',
     'intermediate'),

    ('ff001122-6677-4889-aaab-ccddeeff0011',
     'Kettlebell Power',
     'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22',
     55, 10,
     'Kettlebell-focused class building strength, power and full-body conditioning.',
     'Kettlebell Power centres on the foundational kettlebell movements — the swing, clean, press, snatch and goblet squat — taught progressively across a structured programme. The first two weeks of each block are technique-focused before loads increase. This class develops grip strength, posterior chain power and cardiovascular capacity simultaneously.',
     'intermediate');

-- CLASS CATEGORIES
INSERT INTO class_categories (class_id, category_name) VALUES
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'Yoga'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'Flexibility'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'HIIT'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'Cardio'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'Strength'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'Cycling'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'Cardio'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'Pilates'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'Flexibility'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'Boxing'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'Cardio'),
    ('aabbccdd-1122-4334-a556-778899aabbcc', 'Cardio'),
    ('bbccddee-2233-4445-b667-8899aabbccdd', 'Cardio'),
    ('ccddeeff-3344-4556-a778-99aabbccddee', 'Strength'),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', 'Flexibility'),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', 'HIIT'),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', 'Cardio'),
    ('ff001122-6677-4889-aaab-ccddeeff0011', 'Strength');

-- CLASS SCHEDULE
INSERT INTO class_schedule (class_id, weekday, start_time) VALUES
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'monday',    '08:00'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'thursday',  '08:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'tuesday',   '07:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'friday',    '07:00'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'wednesday', '10:00'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'saturday',  '10:00'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'monday',    '17:00'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'wednesday', '17:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'tuesday',   '10:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'friday',    '10:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'thursday',  '18:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'saturday',  '18:00'),
    ('aabbccdd-1122-4334-a556-778899aabbcc', 'monday',    '19:00'),
    ('aabbccdd-1122-4334-a556-778899aabbcc', 'thursday',  '19:00'),
    ('bbccddee-2233-4445-b667-8899aabbccdd', 'tuesday',   '06:30'),
    ('bbccddee-2233-4445-b667-8899aabbccdd', 'saturday',  '07:00'),
    ('ccddeeff-3344-4556-a778-99aabbccddee', 'wednesday', '18:00'),
    ('ccddeeff-3344-4556-a778-99aabbccddee', 'saturday',  '12:00'),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', 'tuesday',   '21:00'),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', 'friday',    '21:00'),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', 'wednesday', '07:00'),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', 'friday',    '17:00'),
    ('ff001122-6677-4889-aaab-ccddeeff0011', 'thursday',  '07:00'),
    ('ff001122-6677-4889-aaab-ccddeeff0011', 'saturday',  '09:00');

-- PAST CLASS INSTANCES
-- 8 weeks: 2026-04-06 to 2026-05-30
-- Yoga Flow — mondays 08:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-06', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-13', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-20', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-27', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-04', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-11', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-18', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-25', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60);
-- Yoga Flow — thursdays 08:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-09', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-16', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-23', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-04-30', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-07', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-14', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-21', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', '2026-05-28', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '08:00', 60);

-- HIIT Blast — tuesdays 07:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-04-07', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-04-14', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-04-21', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-04-28', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-05', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-12', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-19', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-26', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45);
-- HIIT Blast — fridays 07:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-04-10', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-04-17', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-04-24', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-01', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-08', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-15', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-22', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', '2026-05-29', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '07:00', 45);

-- Strength Foundations — wednesdays 10:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-04-08', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-04-15', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-04-22', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-04-29', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-06', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-13', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-20', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-27', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60);
-- Strength Foundations — saturdays 10:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-04-11', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-04-18', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-04-25', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-02', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-09', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-16', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-23', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', '2026-05-30', '2ba703da-f2aa-4e36-b97b-4434afb9ad61', '10:00', 60);

-- Spin Cycling — mondays 17:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-06', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-13', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-20', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-27', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-04', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-11', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-18', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-25', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45);
-- Spin Cycling — wednesdays 17:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-08', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-15', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-22', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-04-29', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-06', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-13', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-20', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', '2026-05-27', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '17:00', 45);

-- Pilates Core — tuesdays 10:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-04-07', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-04-14', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-04-21', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-04-28', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-05', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-12', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-19', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-26', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60);
-- Pilates Core — fridays 10:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-04-10', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-04-17', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-04-24', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-01', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-08', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-15', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-22', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', '2026-05-29', '5c53f5ab-7f39-4016-9694-f25c4c82673f', '10:00', 60);

-- Boxing Cardio — thursdays 18:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-04-09', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-04-16', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-04-23', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-04-30', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-07', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-14', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-21', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-28', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60);
-- Boxing Cardio — saturdays 18:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-04-11', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-04-18', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-04-25', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-02', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-09', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-16', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-23', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', '2026-05-30', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', '18:00', 60);

-- ENROLLMENTS
-- Uses INSERT OR IGNORE + SELECT to enroll each member in all instances of their classes.
-- enrolled_at is set to 2 days before each instance at 08:00.

-- Yoga Flow (capacity 15) — 11 members enrolled
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c5b22446-519e-46ea-8f4c-e1366517b8c8', id, datetime(instance_date, '-2 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', id, datetime(instance_date, '-2 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', id, datetime(instance_date, '-3 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', id, datetime(instance_date, '-2 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', id, datetime(instance_date, '-1 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', id, datetime(instance_date, '-3 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99', id, datetime(instance_date, '-2 days', 'start of day', '+12 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', id, datetime(instance_date, '-1 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a2eebc99-9c0b-4ef8-bb6d-6bb9bd380add', id, datetime(instance_date, '-4 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c2eebc99-9c0b-4ef8-bb6d-6bb9bd380aff', id, datetime(instance_date, '-2 days', 'start of day', '+14 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e2eebc99-9c0b-4ef8-bb6d-6bb9bd380b22', id, datetime(instance_date, '-1 days', 'start of day', '+18 hours') FROM class_instances WHERE class_id = '0d69f783-49b7-4e47-92cf-9b2b13eb153c';

-- HIIT Blast (capacity 20) — 10 members enrolled
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', id, datetime(instance_date, '-3 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', id, datetime(instance_date, '-2 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', id, datetime(instance_date, '-1 days', 'start of day', '+20 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', id, datetime(instance_date, '-2 days', 'start of day', '+6 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', id, datetime(instance_date, '-3 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', id, datetime(instance_date, '-1 days', 'start of day', '+19 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', id, datetime(instance_date, '-4 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', id, datetime(instance_date, '-2 days', 'start of day', '+17 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', id, datetime(instance_date, '-1 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f2eebc99-9c0b-4ef8-bb6d-6bb9bd380b33', id, datetime(instance_date, '-3 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = '130b225d-402d-49f0-b39e-c4b75e58adf5';

-- Strength Foundations (capacity 15) — 9 members enrolled
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c5b22446-519e-46ea-8f4c-e1366517b8c8', id, datetime(instance_date, '-2 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', id, datetime(instance_date, '-3 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', id, datetime(instance_date, '-1 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', id, datetime(instance_date, '-2 days', 'start of day', '+18 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', id, datetime(instance_date, '-4 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', id, datetime(instance_date, '-1 days', 'start of day', '+20 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', id, datetime(instance_date, '-2 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', id, datetime(instance_date, '-3 days', 'start of day', '+12 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f2eebc99-9c0b-4ef8-bb6d-6bb9bd380b33', id, datetime(instance_date, '-1 days', 'start of day', '+16 hours') FROM class_instances WHERE class_id = '40dbe72a-71c4-459a-9124-97454b31d1b9';

-- Spin Cycling (capacity 20) — 9 members enrolled
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c5b22446-519e-46ea-8f4c-e1366517b8c8', id, datetime(instance_date, '-1 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', id, datetime(instance_date, '-2 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', id, datetime(instance_date, '-3 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', id, datetime(instance_date, '-1 days', 'start of day', '+19 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', id, datetime(instance_date, '-4 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a2eebc99-9c0b-4ef8-bb6d-6bb9bd380add', id, datetime(instance_date, '-2 days', 'start of day', '+15 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', id, datetime(instance_date, '-1 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c2eebc99-9c0b-4ef8-bb6d-6bb9bd380aff', id, datetime(instance_date, '-3 days', 'start of day', '+13 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e2eebc99-9c0b-4ef8-bb6d-6bb9bd380b22', id, datetime(instance_date, '-2 days', 'start of day', '+20 hours') FROM class_instances WHERE class_id = '4535076f-8344-4ec7-a0bc-0548fe01f575';

-- Pilates Core (capacity 12) — 8 members enrolled
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c5b22446-519e-46ea-8f4c-e1366517b8c8', id, datetime(instance_date, '-2 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', id, datetime(instance_date, '-3 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', id, datetime(instance_date, '-1 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', id, datetime(instance_date, '-2 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', id, datetime(instance_date, '-4 days', 'start of day', '+14 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99', id, datetime(instance_date, '-1 days', 'start of day', '+18 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', id, datetime(instance_date, '-2 days', 'start of day', '+16 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e2eebc99-9c0b-4ef8-bb6d-6bb9bd380b22', id, datetime(instance_date, '-3 days', 'start of day', '+12 hours') FROM class_instances WHERE class_id = '4f2ac143-f6e0-4182-be4e-a75cb4938ff3';

-- Boxing Cardio (capacity 18) — 9 members enrolled
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', id, datetime(instance_date, '-2 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', id, datetime(instance_date, '-1 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', id, datetime(instance_date, '-3 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', id, datetime(instance_date, '-2 days', 'start of day', '+19 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', id, datetime(instance_date, '-4 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', id, datetime(instance_date, '-1 days', 'start of day', '+17 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', id, datetime(instance_date, '-2 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', id, datetime(instance_date, '-3 days', 'start of day', '+13 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f2eebc99-9c0b-4ef8-bb6d-6bb9bd380b33', id, datetime(instance_date, '-1 days', 'start of day', '+21 hours') FROM class_instances WHERE class_id = 'd0f06029-c5cc-406b-8963-1caa97e6ca0e';

-- REVIEWS (one per user per class, created_at after last attended instance)
INSERT INTO reviews (class_id, user_id, rating, comment, created_at) VALUES
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'c5b22446-519e-46ea-8f4c-e1366517b8c8', 5, 'Ana is an incredible instructor. Every session leaves me feeling centred and energised. Highly recommended for all levels.', '2026-05-20 09:30:00'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', 5, 'I had never done yoga before joining this class. The pace is perfect for beginners and Ana explains each posture clearly.', '2026-05-15 10:00:00'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', 4, 'Relaxing and challenging at the same time. I have noticed real improvements in my flexibility after just a month.', '2026-05-18 08:45:00'),
    ('0d69f783-49b7-4e47-92cf-9b2b13eb153c', 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', 4, 'Great atmosphere and a well-structured class. Would love an advanced option in the future.', '2026-05-22 09:15:00'),

    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 5, 'Carlos pushes you to your limit in the best possible way. Best cardio class I have ever attended.', '2026-05-27 07:30:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 5, 'Intense and effective. I have dropped 4 kg since starting HIIT Blast two months ago.', '2026-05-16 08:00:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', 3, 'Very demanding. Make sure you are already reasonably fit before signing up, otherwise it can be overwhelming.', '2026-05-12 07:45:00'),
    ('130b225d-402d-49f0-b39e-c4b75e58adf5', 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', 4, 'High energy class with great music. Carlos gives clear modifications for exercises. Solid 4 stars.', '2026-05-23 08:20:00'),

    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'c5b22446-519e-46ea-8f4c-e1366517b8c8', 4, 'This class gave me the confidence to use the free-weight area on my own. Carlos is patient and knowledgeable.', '2026-05-21 11:00:00'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 5, 'Perfect for anyone wanting to learn proper form. I have avoided injuries thanks to what I learned here.', '2026-05-17 10:30:00'),
    ('40dbe72a-71c4-459a-9124-97454b31d1b9', 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', 4, 'Solid fundamentals class. Progressive structure makes it easy to track your improvement week to week.', '2026-05-24 10:00:00'),

    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'c5b22446-519e-46ea-8f4c-e1366517b8c8', 5, 'Rui makes every session fly by. The hill climbs are brutal but the endorphin rush afterwards is worth it.', '2026-05-26 18:00:00'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', 4, 'Fun class with great playlists. The bikes are well maintained and the room temperature is comfortable.', '2026-05-14 17:45:00'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', 5, 'I started Spin Cycling to improve my outdoor cycling fitness and the results have been fantastic.', '2026-05-20 18:30:00'),
    ('4535076f-8344-4ec7-a0bc-0548fe01f575', 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', 4, 'Good mix of intensities. Rui always checks in with newer members to make sure they are following along.', '2026-05-11 17:30:00'),

    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'c5b22446-519e-46ea-8f4c-e1366517b8c8', 5, 'My back pain has almost disappeared since I started Pilates Core. Ana is a true specialist.', '2026-05-19 11:00:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', 5, 'Small class size means you get real attention. I finally understand what "engaging the core" means.', '2026-05-23 10:30:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', 4, 'Deceptively hard! Tiny movements that leave your abs burning for days. Absolutely worth it.', '2026-05-16 10:45:00'),
    ('4f2ac143-f6e0-4182-be4e-a75cb4938ff3', 'c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99', 5, 'Wonderful class. Calm, focused and really effective. I look forward to every session.', '2026-05-30 10:00:00'),

    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 5, 'Rui has real boxing experience and it shows. The technique coaching is top-notch and the bag rounds are addictive.', '2026-05-29 19:00:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', 4, 'High-energy class that flies by. Excellent stress relief after a tough week at work.', '2026-05-22 19:30:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 3, 'Enjoyable class but quite advanced. A beginner-friendly boxing option would be a great addition to the schedule.', '2026-05-15 18:45:00'),
    ('d0f06029-c5cc-406b-8963-1caa97e6ca0e', 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', 5, 'Best class in the gym. Rui keeps the energy high and makes sure everyone is working at the right level.', '2026-05-28 19:15:00');

-- Zumba Dance — mondays 19:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-06', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-13', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-20', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-27', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-04', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-11', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-18', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-25', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60);
-- Zumba Dance — thursdays 19:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-09', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-16', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-23', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-04-30', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-07', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-14', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-21', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60),
    ('aabbccdd-1122-4334-a556-778899aabbcc', '2026-05-28', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '19:00', 60);

-- Morning Run Club — tuesdays 06:30
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-04-07', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-04-14', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-04-21', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-04-28', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-05', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-12', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-19', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-26', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '06:30', 45);
-- Morning Run Club — saturdays 07:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-04-11', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-04-18', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-04-25', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-02', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-09', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-16', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-23', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45),
    ('bbccddee-2233-4445-b667-8899aabbccdd', '2026-05-30', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 45);

-- Heavy Lifting — wednesdays 18:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-04-08', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-04-15', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-04-22', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-04-29', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-06', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-13', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-20', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-27', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '18:00', 60);
-- Heavy Lifting — saturdays 12:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-04-11', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-04-18', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-04-25', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-02', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-09', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-16', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-23', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60),
    ('ccddeeff-3344-4556-a778-99aabbccddee', '2026-05-30', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '12:00', 60);

-- Stretch & Recover — tuesdays 21:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-04-07', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-04-14', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-04-21', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-04-28', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-05', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-12', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-19', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-26', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45);
-- Stretch & Recover — fridays 21:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-04-10', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-04-17', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-04-24', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-01', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-08', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-15', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-22', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', '2026-05-29', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', '21:00', 45);

-- Functional HIIT — wednesdays 07:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-04-08', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-04-15', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-04-22', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-04-29', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-06', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-13', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-20', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-27', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '07:00', 50);
-- Functional HIIT — fridays 17:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-04-10', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-04-17', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-04-24', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-01', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-08', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-15', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-22', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', '2026-05-29', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', '17:00', 50);

-- Kettlebell Power — thursdays 07:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-04-09', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-04-16', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-04-23', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-04-30', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-07', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-14', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-21', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-28', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '07:00', 55);
-- Kettlebell Power — saturdays 09:00
INSERT INTO class_instances (class_id, instance_date, trainer_id, start_time, duration) VALUES
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-04-11', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-04-18', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-04-25', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-02', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-09', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-16', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-23', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55),
    ('ff001122-6677-4889-aaab-ccddeeff0011', '2026-05-30', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', '09:00', 55);

-- Zumba Dance (capacity 20) — 6 members
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c5b22446-519e-46ea-8f4c-e1366517b8c8', id, datetime(instance_date, '-1 days', 'start of day', '+14 hours') FROM class_instances WHERE class_id = 'aabbccdd-1122-4334-a556-778899aabbcc';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', id, datetime(instance_date, '-2 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = 'aabbccdd-1122-4334-a556-778899aabbcc';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', id, datetime(instance_date, '-3 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = 'aabbccdd-1122-4334-a556-778899aabbcc';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', id, datetime(instance_date, '-1 days', 'start of day', '+18 hours') FROM class_instances WHERE class_id = 'aabbccdd-1122-4334-a556-778899aabbcc';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99', id, datetime(instance_date, '-2 days', 'start of day', '+12 hours') FROM class_instances WHERE class_id = 'aabbccdd-1122-4334-a556-778899aabbcc';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e2eebc99-9c0b-4ef8-bb6d-6bb9bd380b22', id, datetime(instance_date, '-4 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = 'aabbccdd-1122-4334-a556-778899aabbcc';

-- Morning Run Club (capacity 15) — 7 members
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', id, datetime(instance_date, '-2 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = 'bbccddee-2233-4445-b667-8899aabbccdd';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', id, datetime(instance_date, '-1 days', 'start of day', '+20 hours') FROM class_instances WHERE class_id = 'bbccddee-2233-4445-b667-8899aabbccdd';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', id, datetime(instance_date, '-3 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = 'bbccddee-2233-4445-b667-8899aabbccdd';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', id, datetime(instance_date, '-2 days', 'start of day', '+6 hours') FROM class_instances WHERE class_id = 'bbccddee-2233-4445-b667-8899aabbccdd';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', id, datetime(instance_date, '-4 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = 'bbccddee-2233-4445-b667-8899aabbccdd';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', id, datetime(instance_date, '-1 days', 'start of day', '+19 hours') FROM class_instances WHERE class_id = 'bbccddee-2233-4445-b667-8899aabbccdd';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f2eebc99-9c0b-4ef8-bb6d-6bb9bd380b33', id, datetime(instance_date, '-2 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = 'bbccddee-2233-4445-b667-8899aabbccdd';

-- Heavy Lifting (capacity 10) — 6 members
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', id, datetime(instance_date, '-3 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = 'ccddeeff-3344-4556-a778-99aabbccddee';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', id, datetime(instance_date, '-2 days', 'start of day', '+14 hours') FROM class_instances WHERE class_id = 'ccddeeff-3344-4556-a778-99aabbccddee';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', id, datetime(instance_date, '-1 days', 'start of day', '+18 hours') FROM class_instances WHERE class_id = 'ccddeeff-3344-4556-a778-99aabbccddee';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', id, datetime(instance_date, '-4 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = 'ccddeeff-3344-4556-a778-99aabbccddee';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', id, datetime(instance_date, '-2 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = 'ccddeeff-3344-4556-a778-99aabbccddee';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f2eebc99-9c0b-4ef8-bb6d-6bb9bd380b33', id, datetime(instance_date, '-1 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = 'ccddeeff-3344-4556-a778-99aabbccddee';

-- Stretch & Recover (capacity 15) — 7 members
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c5b22446-519e-46ea-8f4c-e1366517b8c8', id, datetime(instance_date, '-2 days', 'start of day', '+15 hours') FROM class_instances WHERE class_id = 'ddeeff00-4455-4667-b889-aabbccddeeff';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', id, datetime(instance_date, '-1 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = 'ddeeff00-4455-4667-b889-aabbccddeeff';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', id, datetime(instance_date, '-3 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = 'ddeeff00-4455-4667-b889-aabbccddeeff';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', id, datetime(instance_date, '-2 days', 'start of day', '+13 hours') FROM class_instances WHERE class_id = 'ddeeff00-4455-4667-b889-aabbccddeeff';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', id, datetime(instance_date, '-4 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = 'ddeeff00-4455-4667-b889-aabbccddeeff';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a2eebc99-9c0b-4ef8-bb6d-6bb9bd380add', id, datetime(instance_date, '-1 days', 'start of day', '+19 hours') FROM class_instances WHERE class_id = 'ddeeff00-4455-4667-b889-aabbccddeeff';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'c2eebc99-9c0b-4ef8-bb6d-6bb9bd380aff', id, datetime(instance_date, '-2 days', 'start of day', '+16 hours') FROM class_instances WHERE class_id = 'ddeeff00-4455-4667-b889-aabbccddeeff';

-- Functional HIIT (capacity 12) — 6 members
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', id, datetime(instance_date, '-1 days', 'start of day', '+6 hours') FROM class_instances WHERE class_id = 'eeff0011-5566-4778-a99a-bbccddeeff00';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', id, datetime(instance_date, '-3 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = 'eeff0011-5566-4778-a99a-bbccddeeff00';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', id, datetime(instance_date, '-2 days', 'start of day', '+7 hours') FROM class_instances WHERE class_id = 'eeff0011-5566-4778-a99a-bbccddeeff00';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', id, datetime(instance_date, '-1 days', 'start of day', '+21 hours') FROM class_instances WHERE class_id = 'eeff0011-5566-4778-a99a-bbccddeeff00';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', id, datetime(instance_date, '-4 days', 'start of day', '+10 hours') FROM class_instances WHERE class_id = 'eeff0011-5566-4778-a99a-bbccddeeff00';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f2eebc99-9c0b-4ef8-bb6d-6bb9bd380b33', id, datetime(instance_date, '-2 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = 'eeff0011-5566-4778-a99a-bbccddeeff00';

-- Kettlebell Power (capacity 10) — 5 members
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'd0eebc99-9c0b-4ef8-bb6d-6bb9bd380a44', id, datetime(instance_date, '-2 days', 'start of day', '+8 hours') FROM class_instances WHERE class_id = 'ff001122-6677-4889-aaab-ccddeeff0011';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', id, datetime(instance_date, '-1 days', 'start of day', '+20 hours') FROM class_instances WHERE class_id = 'ff001122-6677-4889-aaab-ccddeeff0011';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', id, datetime(instance_date, '-3 days', 'start of day', '+9 hours') FROM class_instances WHERE class_id = 'ff001122-6677-4889-aaab-ccddeeff0011';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', id, datetime(instance_date, '-2 days', 'start of day', '+17 hours') FROM class_instances WHERE class_id = 'ff001122-6677-4889-aaab-ccddeeff0011';
INSERT OR IGNORE INTO enrollments (user_id, instance_id, enrolled_at)
SELECT 'a2eebc99-9c0b-4ef8-bb6d-6bb9bd380add', id, datetime(instance_date, '-4 days', 'start of day', '+11 hours') FROM class_instances WHERE class_id = 'ff001122-6677-4889-aaab-ccddeeff0011';

INSERT INTO reviews (class_id, user_id, rating, comment, created_at) VALUES
    ('aabbccdd-1122-4334-a556-778899aabbcc', 'c5b22446-519e-46ea-8f4c-e1366517b8c8', 5, 'Marta''s energy is infectious! I have never smiled so much during a workout. A perfect stress reliever after a long week.', '2026-05-20 20:30:00'),
    ('aabbccdd-1122-4334-a556-778899aabbcc', 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', 5, 'Absolutely brilliant. I arrived with two left feet and now I actually look forward to dancing. Marta is endlessly patient.', '2026-05-22 21:00:00'),
    ('aabbccdd-1122-4334-a556-778899aabbcc', 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', 4, 'So much fun and a real cardio workout too. The music selection is excellent. I would rate it higher if the room was a bit cooler!', '2026-05-18 20:15:00'),
    ('aabbccdd-1122-4334-a556-778899aabbcc', 'a1eebc99-9c0b-4ef8-bb6d-6bb9bd380a77', 5, 'Best class on the timetable. No pressure, all fun, and you burn serious calories without realising it. Thank you Marta!', '2026-05-25 19:45:00'),

    ('bbccddee-2233-4445-b667-8899aabbccdd', 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 4, 'Diogo plans great routes and keeps the group together well. My 5 km time has dropped by nearly a minute since I joined.', '2026-05-19 08:00:00'),
    ('bbccddee-2233-4445-b667-8899aabbccdd', 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', 5, 'Running in a group is so much more motivating than solo. Diogo adjusts pace for different abilities and never leaves anyone behind.', '2026-05-26 09:00:00'),
    ('bbccddee-2233-4445-b667-8899aabbccdd', 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', 4, 'The route variety keeps it interesting. I especially liked the riverside trail session — beautiful and challenging.', '2026-05-13 08:30:00'),
    ('bbccddee-2233-4445-b667-8899aabbccdd', 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', 3, 'Good concept but the early start is brutal. Once you are out there it is worth it, but getting out of bed is the hard part.', '2026-05-07 07:45:00'),

    ('ccddeeff-3344-4556-a778-99aabbccddee', 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 5, 'Pedro''s programming is serious. Eight weeks in and I hit a 10 kg PR on my deadlift. The technique focus in the early sessions paid dividends.', '2026-05-28 19:00:00'),
    ('ccddeeff-3344-4556-a778-99aabbccddee', 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', 5, 'Exactly what I needed after years of aimless gym time. Structured, progressive and well-coached. Pedro knows his subject inside out.', '2026-05-21 18:30:00'),
    ('ccddeeff-3344-4556-a778-99aabbccddee', 'd2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', 4, 'Great class for serious lifters. Demanding but fair. The small group size means you really get individual coaching.', '2026-05-14 19:15:00'),

    ('ddeeff00-4455-4667-b889-aabbccddeeff', 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', 5, 'My lower back pain has improved dramatically after just three weeks. Marta explains the purpose of every stretch clearly. Genuinely transformative.', '2026-05-22 21:30:00'),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', 5, 'I use this class as a recovery session after heavy training days. Gentle, effective and leaves you feeling amazing. Marta is wonderful.', '2026-05-16 21:00:00'),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', 4, 'Very well structured. The foam rolling section really prepares your muscles for the deeper stretches that follow.', '2026-05-08 21:45:00'),
    ('ddeeff00-4455-4667-b889-aabbccddeeff', 'c2eebc99-9c0b-4ef8-bb6d-6bb9bd380aff', 5, 'Underrated class. Some positions are genuinely challenging. A must-do alongside any strength or HIIT programme.', '2026-05-29 22:00:00'),

    ('eeff0011-5566-4778-a99a-bbccddeeff00', 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 5, 'Diogo keeps things fresh every session. No two workouts are the same. Genuinely functional movements that carry over into everyday life.', '2026-05-27 17:45:00'),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', 4, 'Good class for overall conditioning. Came back from a shoulder issue and Diogo provided thoughtful modifications throughout. Much appreciated.', '2026-05-13 18:00:00'),
    ('eeff0011-5566-4778-a99a-bbccddeeff00', 'd2eebc99-9c0b-4ef8-bb6d-6bb9bd380b11', 4, 'Challenging but accessible. The work-to-rest ratios are well designed and Diogo explains the energy system behind each block. Educational as well as effective.', '2026-05-20 07:30:00'),

    ('ff001122-6677-4889-aaab-ccddeeff0011', 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', 5, 'Pedro is an exceptional kettlebell coach. The swing technique session in week one alone was worth the whole month. My posture has improved noticeably.', '2026-05-22 07:30:00'),
    ('ff001122-6677-4889-aaab-ccddeeff0011', 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', 5, 'Kettlebells are deceptively hard and Pedro makes sure you earn every rep. My grip strength is through the roof.', '2026-05-15 09:30:00'),
    ('ff001122-6677-4889-aaab-ccddeeff0011', 'b1eebc99-9c0b-4ef8-bb6d-6bb9bd380a88', 4, 'Solid programming. The snatch is still a work in progress for me but Pedro is patient and breaks the movement down well.', '2026-05-08 09:00:00');

-- MESSAGES
-- Maria Rodrigues → Carlos Mendes: HIIT Blast enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', '2ba703da-f2aa-4e36-b97b-4434afb9ad61',
     'Hi Carlos! I am interested in HIIT Blast but I am a bit worried about the intensity — I have been doing light cardio for a few months but nothing this demanding. Do you think I can keep up?',
     '2026-04-04 10:00:00'),
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
     'Hi Maria! Honestly, the class is demanding but everything is scalable. You control your intensity — if a jump feels like too much, step it instead. A few months of consistent cardio is actually a solid base to build from.',
     '2026-04-04 10:45:00'),
    ('a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', '2ba703da-f2aa-4e36-b97b-4434afb9ad61',
     'That is reassuring. Would it be better to start with a Tuesday or Friday session? I want to make sure I can recover properly the next day.',
     '2026-04-04 11:10:00'),
    ('2ba703da-f2aa-4e36-b97b-4434afb9ad61', 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
     'Try Tuesday — the energy in the early morning is great and you have the whole day to refuel properly. Eat a light snack about an hour before and bring plenty of water. See you at 07:00!',
     '2026-04-04 11:30:00');

-- Tiago Oliveira → Rui Santos: Spin Cycling enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209',
     'Hey Rui! I used to cycle outdoors regularly but I have never done indoor spinning before. How different is it, and do I need to bring my own shoes?',
     '2026-04-05 08:30:00'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66',
     'Hi Tiago! Your outdoor cycling background is a big advantage — you will pick up the rhythm quickly. Indoor spinning is more interval-focused than steady road riding. Clip-in shoes are available at reception, no need to bring your own.',
     '2026-04-05 09:10:00'),
    ('f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66', '9b8abb0f-2ce0-4d3d-902b-75c01ce9a209',
     'Great. What resistance level should I aim for as a first-timer? I do not want to burn out in the first ten minutes.',
     '2026-04-05 09:40:00'),
    ('9b8abb0f-2ce0-4d3d-902b-75c01ce9a209', 'f0eebc99-9c0b-4ef8-bb6d-6bb9bd380a66',
     'Start conservative — around 40 to 50 percent of what feels like your maximum. I call out resistance numbers during the session so just dial back a couple of notches from my suggestions until you find your range. See you Monday at 17:00!',
     '2026-04-05 10:00:00');

-- Catarina Nunes → Ana Lima: Yoga Flow enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99', '5c53f5ab-7f39-4016-9694-f25c4c82673f',
     'Hi Ana! I have been curious about yoga for a while but I am very stiff — I can barely touch my knees when bending forward. Would I embarrass myself in Yoga Flow?',
     '2026-04-06 13:00:00'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99',
     'Hi Catarina! Stiffness is exactly why people come to yoga — not a reason to stay away! In Yoga Flow we use blocks and straps to make every pose accessible. There is truly no judgement and everyone starts somewhere.',
     '2026-04-06 13:45:00'),
    ('c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99', '5c53f5ab-7f39-4016-9694-f25c4c82673f',
     'I feel much better hearing that! Should I come to the Monday or Thursday class first? Also, do I need to bring a mat?',
     '2026-04-06 14:10:00'),
    ('5c53f5ab-7f39-4016-9694-f25c4c82673f', 'c1eebc99-9c0b-4ef8-bb6d-6bb9bd380a99',
     'Come Monday — I tend to introduce modifications more carefully at the start of the week. Mats are provided in the studio, but if you have your own and prefer it, feel free to bring it. Looking forward to seeing you at 08:00!',
     '2026-04-06 14:30:00');

-- Sofia Costa → Marta Ribeiro: Zumba Dance enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('c5b22446-519e-46ea-8f4c-e1366517b8c8', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb',
     'Hi Marta! I saw the new Zumba Dance class on the schedule. I have never done any dance fitness before — do you think it is suitable for a complete beginner?',
     '2026-04-05 14:30:00'),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'c5b22446-519e-46ea-8f4c-e1366517b8c8',
     'Hi Sofia! Absolutely — the class is designed for all levels. We start with simple steps and build gradually. No experience needed at all, just bring energy and enjoy yourself!',
     '2026-04-05 15:10:00'),
    ('c5b22446-519e-46ea-8f4c-e1366517b8c8', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb',
     'That is great to hear! I will sign up for the Monday session. What should I wear and bring?',
     '2026-04-05 15:45:00'),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'c5b22446-519e-46ea-8f4c-e1366517b8c8',
     'Just comfortable workout clothes and trainers with good lateral support — nothing special. Bring a water bottle. See you Monday at 19:00!',
     '2026-04-05 16:00:00');

-- João Ferreira → Diogo Carvalho: Morning Run Club enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc',
     'Hey Diogo, I am interested in the Morning Run Club. What pace does the group usually run at? I am comfortable around 5:30 to 6:00 min/km.',
     '2026-04-06 09:15:00'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d',
     'Hi João! That pace is perfect. We target a conversational effort — roughly 5:45 to 6:15 min/km — so you can hold a conversation while running. The goal is aerobic base, not speed.',
     '2026-04-06 10:00:00'),
    ('fdf82eee-2f65-41e3-90e8-d3a85dd63a8d', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc',
     'Sounds ideal. Do you send route maps in advance? I would like to know what to expect terrain-wise.',
     '2026-04-06 10:30:00'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'fdf82eee-2f65-41e3-90e8-d3a85dd63a8d',
     'Yes! I post the route the evening before each session. This Tuesday we are doing the riverside trail — about 6 km, mostly flat with a short hill at the halfway point. See you at 06:30!',
     '2026-04-06 11:05:00');

-- Ricardo Lopes → Pedro Alves: Heavy Lifting enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('d1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22',
     'Hi Pedro. I am interested in Heavy Lifting. I have been lifting independently for about a year but never followed a structured programme. Is this class appropriate for my level?',
     '2026-04-07 18:00:00'),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa',
     'Hi Ricardo! One year of consistent lifting is exactly the right background. We focus on technique refinement and periodised loading. You will fit right in and the structured approach will make a real difference.',
     '2026-04-07 18:45:00'),
    ('d1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22',
     'Brilliant. Will we be testing 1RM at any point? I would like to track progress properly.',
     '2026-04-07 19:10:00'),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'd1eebc99-9c0b-4ef8-bb6d-6bb9bd380aaa',
     'Yes — we test at the end of each four-week block. First session is this Wednesday at 18:00. Arrive 10 minutes early for a quick induction and we will get you set up.',
     '2026-04-07 19:30:00');

-- Laura Sousa → Marta Ribeiro: Stretch & Recover enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb',
     'Hi Marta! I have been dealing with persistent lower back tightness for a few months. Would Stretch and Recover be helpful, or is it more for general flexibility?',
     '2026-04-10 11:00:00'),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33',
     'Hi Laura! It is specifically designed to address lower back and hip tension — exactly what you describe. We work through the hip flexors, glutes and thoracic spine which all contribute to lower back tightness. It is gentle but very effective.',
     '2026-04-10 11:30:00'),
    ('c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33', 'e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb',
     'That is really encouraging. Should I try the Tuesday or Friday session first? I would like a bit more individual attention as a new joiner.',
     '2026-04-10 12:00:00'),
    ('e1eebc99-9c0b-4ef8-bb6d-6bb9bd380abb', 'c0eebc99-9c0b-4ef8-bb6d-6bb9bd380a33',
     'Come to Friday — the group is slightly smaller so I can give you more guidance. And remind me about your back at the start and I will tailor some of the positions for you.',
     '2026-04-10 12:20:00');

-- Hugo Gomes → Diogo Carvalho: Functional HIIT enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc',
     'Hey Diogo, quick question about Functional HIIT — how heavy does the equipment get? I am returning from a shoulder injury and have been cleared to exercise but need to be careful with overhead loading.',
     '2026-04-12 16:00:00'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee',
     'Good question Hugo. We use bodyweight, light kettlebells and resistance bands — nothing goes significantly overhead in the standard programme. I always provide modifications and can keep an eye on your form.',
     '2026-04-12 16:30:00'),
    ('b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee', 'f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc',
     'That is really reassuring. I will join the Wednesday morning session this week.',
     '2026-04-12 17:00:00'),
    ('f1eebc99-9c0b-4ef8-bb6d-6bb9bd380acc', 'b2eebc99-9c0b-4ef8-bb6d-6bb9bd380aee',
     'Perfect. Let me know about your shoulder before class starts and I will keep an eye on your positioning throughout. See you Wednesday at 07:00!',
     '2026-04-12 17:15:00');

-- Beatriz Pereira → Pedro Alves: Kettlebell Power enquiry
INSERT INTO messages (sender_id, receiver_id, content, created_at) VALUES
    ('e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22',
     'Hi Pedro! I have been doing HIIT classes for a couple of years but never worked specifically with kettlebells. Is Kettlebell Power a reasonable place to start?',
     '2026-04-14 09:00:00'),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55',
     'Hi Beatriz! Your HIIT background means you already have the cardiovascular base and body awareness. The first two weeks focus entirely on technique before we add any real load — perfect for someone new to the movements.',
     '2026-04-14 09:30:00'),
    ('e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55', 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22',
     'That sounds great. I am keen to learn properly rather than just picking up bad habits. Thursday at 07:00 works well for me.',
     '2026-04-14 09:50:00'),
    ('b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22', 'e0eebc99-9c0b-4ef8-bb6d-6bb9bd380a55',
     'Exactly the right attitude! See you Thursday morning. It is a great way to start the day — you will feel brilliant by 08:00.',
     '2026-04-14 10:05:00');
