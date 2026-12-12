-- Sunum için: bilerek çözümsüz veri. Program üretilemez, nedeni raporlanır.
SET NAMES utf8mb4;
UPDATE courses SET required_capacity = 500 WHERE code = 'CSE101';
INSERT INTO availability (teacher_id, day_of_week, time_slot, is_available)
SELECT 5, d.day, s.slot, 0
FROM (SELECT 'Pazartesi' AS day UNION SELECT 'Salı' UNION SELECT 'Çarşamba' UNION SELECT 'Perşembe' UNION SELECT 'Cuma') d
CROSS JOIN (SELECT 1 AS slot UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
            UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) s
WHERE NOT (d.day = 'Pazartesi' AND s.slot = 1);
