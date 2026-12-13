-- Tek dosyada kurulum: phpMyAdmin > İçe aktar. Mevcut ders_programi tablolarını sıfırlar.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS ders_programi CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE ders_programi;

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

-- Örnek veri (schema.sql'den sonra içe aktarılır)
SET NAMES utf8mb4;

INSERT INTO teachers (id, name, email, department) VALUES
(1, 'Prof. Dr. Ahmet Yılmaz', 'ahmet.yilmaz@mdb.edu.tr', 'Bilgisayar Mühendisliği'),
(2, 'Doç. Dr. Fatma Kaya', 'fatma.kaya@mdb.edu.tr', 'Matematik'),
(3, 'Dr. Öğr. Üyesi Mehmet Demir', 'mehmet.demir@mdb.edu.tr', 'Fizik'),
(4, 'Arş. Gör. Ayşe Çelik', 'ayse.celik@mdb.edu.tr', 'Bilgisayar Mühendisliği'),
(5, 'Prof. Dr. Hasan Şahin', 'hasan.sahin@mdb.edu.tr', 'Elektronik Mühendisliği');

INSERT INTO rooms (id, name, capacity, building, room_type) VALUES
(1, 'D-101', 40, 'D Blok', 'classroom'),
(2, 'D-102', 35, 'D Blok', 'classroom'),
(3, 'LAB-1', 30, 'A Blok', 'lab'),
(4, 'Amfi-1', 120, 'B Blok', 'auditorium');

INSERT INTO student_groups (id, name, grade, student_count, department) VALUES
(1, 'BM-1A', 1, 30, 'Bilgisayar Mühendisliği'),
(2, 'BM-2A', 2, 28, 'Bilgisayar Mühendisliği'),
(3, 'EE-1A', 1, 25, 'Elektronik Mühendisliği');

INSERT INTO courses (id, code, name, teacher_id, student_group_id, weekly_hours, required_capacity, course_type) VALUES
(1, 'CSE101', 'Programlamaya Giriş', 1, 1, 2, 30, 'theory'),
(2, 'CSE102', 'Programlama Lab', 4, 1, 2, 30, 'lab'),
(3, 'MATH101', 'Calculus I', 2, 1, 3, 30, 'theory'),
(4, 'PHYS101', 'Fizik I', 3, 1, 2, 30, 'theory'),
(5, 'CSE201', 'Veri Yapıları', 1, 2, 2, 28, 'theory'),
(6, 'CSE202', 'Algoritmalar', 4, 2, 2, 28, 'theory'),
(7, 'MATH201', 'Lineer Cebir', 2, 2, 2, 28, 'theory'),
(8, 'CSE203', 'Nesneye Yönelik Prog.', 1, 2, 2, 28, 'theory'),
(9, 'EEE101', 'Devre Teorisi', 5, 3, 2, 25, 'theory'),
(10, 'EEE102', 'Elektronik Temelleri', 5, 3, 2, 25, 'theory'),
(11, 'MATH102', 'Calculus II', 2, 3, 3, 25, 'theory'),
(12, 'PHYS102', 'Fizik II', 3, 3, 2, 25, 'theory');

INSERT INTO availability (id, teacher_id, day_of_week, time_slot, is_available) VALUES
(1, 1, 'Cuma', 6, 0),
(2, 1, 'Cuma', 7, 0),
(3, 1, 'Cuma', 8, 0),
(4, 1, 'Cuma', 9, 0),
(5, 2, 'Pazartesi', 1, 0),
(6, 2, 'Pazartesi', 2, 0),
(7, 3, 'Salı', 5, 0),
(8, 3, 'Salı', 6, 0);

-- Demo hesapları (şifreler TEKNIK_KILAVUZ.md içinde)
INSERT INTO users (name, email, password_hash, role) VALUES
('Yönetici', 'admin@mdb.edu.tr', '$2y$10$BGygjtxQBdNn6sqKgDQ/EOw3UxPLz4hh8C3s/1pvm2ZOtvq5QFJ2S', 'admin'),
('İzleyici', 'izleyici@mdb.edu.tr', '$2y$10$X2.uVujp0UNPTBquqLFIMenprVQKBKxHGlOYjNW3ECT2j.AE20lnK', 'viewer');
