-- DPO Ders Programı Oluşturucu - tablo yapısı (MySQL 8 / MariaDB 10.4+)
SET NAMES utf8mb4;
DROP VIEW IF EXISTS v_program;
DROP TABLE IF EXISTS schedule_entries, availability, courses, rooms, student_groups, teachers, users;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','viewer') NOT NULL DEFAULT 'viewer'
) ENGINE=InnoDB;

CREATE TABLE teachers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE rooms (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name      VARCHAR(50) NOT NULL UNIQUE,
    capacity  SMALLINT UNSIGNED NOT NULL,
    building  VARCHAR(50) NOT NULL DEFAULT '',
    room_type VARCHAR(20) NOT NULL DEFAULT 'classroom'
) ENGINE=InnoDB;

CREATE TABLE student_groups (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(50) NOT NULL UNIQUE,
    grade         TINYINT UNSIGNED NOT NULL,
    student_count SMALLINT UNSIGNED NOT NULL,
    department    VARCHAR(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE courses (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code              VARCHAR(20) NOT NULL UNIQUE,
    name              VARCHAR(100) NOT NULL,
    teacher_id        INT UNSIGNED NOT NULL,
    student_group_id  INT UNSIGNED NOT NULL,
    weekly_hours      TINYINT UNSIGNED NOT NULL DEFAULT 2,
    required_capacity SMALLINT UNSIGNED NOT NULL DEFAULT 25,
    course_type       VARCHAR(20) NOT NULL DEFAULT 'theory',
    FOREIGN KEY (teacher_id) REFERENCES teachers(id),
    FOREIGN KEY (student_group_id) REFERENCES student_groups(id)
) ENGINE=InnoDB;

CREATE TABLE availability (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id   INT UNSIGNED NOT NULL,
    day_of_week  VARCHAR(12) NOT NULL,
    time_slot    TINYINT UNSIGNED NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE (teacher_id, day_of_week, time_slot),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE schedule_entries (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id        INT UNSIGNED NOT NULL,
    room_id          INT UNSIGNED NOT NULL,
    day_of_week      VARCHAR(12) NOT NULL,
    time_slot        TINYINT UNSIGNED NOT NULL,
    schedule_version INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE (schedule_version, room_id, day_of_week, time_slot),
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- JOIN'li rapor: phpMyAdmin'de okunabilir haftalık program
CREATE VIEW v_program AS
SELECT s.schedule_version AS versiyon, s.day_of_week AS gun, s.time_slot AS saat,
       c.code AS ders_kodu, c.name AS ders, t.name AS hoca, g.name AS grup, r.name AS derslik
FROM schedule_entries s
JOIN courses c        ON c.id = s.course_id
JOIN teachers t       ON t.id = c.teacher_id
JOIN student_groups g ON g.id = c.student_group_id
JOIN rooms r          ON r.id = s.room_id
ORDER BY s.schedule_version,
         FIELD(s.day_of_week,'Pazartesi','Salı','Çarşamba','Perşembe','Cuma'),
         s.time_slot;
