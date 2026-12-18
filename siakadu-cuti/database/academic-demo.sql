SET NAMES utf8mb4;
START TRANSACTION;

INSERT IGNORE INTO users (username, password_hash, name, role) VALUES
('dosen', '$2y$12$Jb19bowTYIiYiO3K7WR1I.lR42RQWWXyr..hQsgGEiFOJ5RBIWx0y', 'Ratih Maharani', 'lecturer'),
('dosen.b', '$2y$12$Jb19bowTYIiYiO3K7WR1I.lR42RQWWXyr..hQsgGEiFOJ5RBIWx0y', 'Surya Darmawan', 'lecturer');

UPDATE academic_terms SET krs_opens_at = CURRENT_DATE - INTERVAL 7 DAY,
    krs_closes_at = CURRENT_DATE + INTERVAL 30 DAY
WHERE label = '2026/2027 Genap' AND krs_opens_at IS NULL AND krs_closes_at IS NULL;

INSERT IGNORE INTO academic_terms (label) VALUES ('2026/2027 Ganjil');

INSERT IGNORE INTO academic_courses (code, name, credits) VALUES
('SI201', 'Basis Data', 3),
('SI202', 'Pemrograman Web', 3),
('SI203', 'Analisis Sistem', 3),
('SI204', 'Statistika', 2),
('SI101', 'Pengantar Sistem Informasi', 3),
('SI102', 'Dasar Pemrograman', 3);

INSERT IGNORE INTO academic_classes (term_id, course_id, lecturer_id, section, weekday, starts_at, ends_at, room, capacity)
SELECT t.id, c.id, u.id, x.section, x.weekday, x.starts_at, x.ends_at, x.room, x.capacity
FROM (
    SELECT '2026/2027 Genap' AS term, 'SI201' AS code, 'dosen' AS teacher, 'A' AS section, 1 AS weekday,
        '08:00:00' AS starts_at, '10:00:00' AS ends_at, 'Lab Basis Data' AS room, 1 AS capacity
    UNION ALL SELECT '2026/2027 Genap','SI201','dosen.b','B',2,'10:00:00','12:00:00','Lab Komputer 2',24
    UNION ALL SELECT '2026/2027 Genap','SI202','dosen','A',1,'13:00:00','15:00:00','Lab Komputer 1',25
    UNION ALL SELECT '2026/2027 Genap','SI203','dosen.b','A',1,'09:00:00','11:00:00','Ruang A-201',24
    UNION ALL SELECT '2026/2027 Genap','SI204','dosen.b','A',3,'08:00:00','09:40:00','Ruang A-204',25
    UNION ALL SELECT '2026/2027 Ganjil','SI101','dosen','A',1,'08:00:00','10:00:00','Ruang A-101',30
    UNION ALL SELECT '2026/2027 Ganjil','SI102','dosen.b','A',2,'08:00:00','10:00:00','Lab Komputer 2',30
) x
JOIN academic_terms t ON t.label = x.term
JOIN academic_courses c ON c.code = x.code
JOIN users u ON u.username = x.teacher AND u.role = 'lecturer';

INSERT IGNORE INTO krs_plans (student_id, term_id, finalized_at)
SELECT s.id, t.id, '2026-08-20 09:00:00'
FROM students s JOIN users u ON u.id = s.user_id
JOIN academic_terms t ON t.label = '2026/2027 Ganjil'
WHERE u.username IN ('mahasiswa.a','mahasiswa.b');

INSERT IGNORE INTO krs_items (plan_id, class_id, grade_draft, grade_published, published_at)
SELECT p.id, c.id, IF(x.code = 'SI101', 'A', 'B'), IF(x.code = 'SI101', 'A', 'B'), '2026-12-10 13:00:00'
FROM krs_plans p JOIN students s ON s.id = p.student_id
JOIN users u ON u.id = s.user_id
JOIN academic_terms t ON t.id = p.term_id
JOIN academic_classes c ON c.term_id = t.id
JOIN academic_courses x ON x.id = c.course_id
WHERE t.label = '2026/2027 Ganjil' AND p.finalized_at IS NOT NULL
AND u.username IN ('mahasiswa.a','mahasiswa.b') AND c.section = 'A' AND x.code IN ('SI101','SI102');
COMMIT;

