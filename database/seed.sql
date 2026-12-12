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
