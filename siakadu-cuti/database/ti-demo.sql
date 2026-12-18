SET NAMES utf8mb4;
START TRANSACTION;

INSERT IGNORE INTO users (username, password_hash, name, role)
SELECT 'mahasiswa.baru', password_hash, 'Nara Wicaksana', 'student' FROM users WHERE username = 'mahasiswa.a';
INSERT IGNORE INTO students (user_id, npm)
SELECT id, '2600000003' FROM users WHERE username = 'mahasiswa.baru' AND role = 'student';

INSERT IGNORE INTO academic_terms (label) VALUES ('2025/2026 Ganjil'), ('2026/2027 Ganjil');
-- Dua periode dibuka untuk simulasi dua angkatan di lingkungan demo.
UPDATE academic_terms SET krs_opens_at = CURRENT_DATE - INTERVAL 7 DAY,
    krs_closes_at = CURRENT_DATE + INTERVAL 30 DAY
WHERE label IN ('2026/2027 Ganjil', '2026/2027 Genap') AND krs_opens_at IS NULL AND krs_closes_at IS NULL;

INSERT IGNORE INTO student_academic_profiles (student_id, curriculum_id, entry_year, current_term_id)
SELECT s.id, curriculum.id, IF(u.username = 'mahasiswa.baru', 2026, 2025), t.id
FROM students s JOIN users u ON u.id = s.user_id
JOIN academic_curricula curriculum ON curriculum.code = 'TI-UNILA-PUBLIK'
JOIN academic_terms t ON t.label = IF(u.username = 'mahasiswa.baru', '2026/2027 Ganjil', '2026/2027 Genap')
WHERE u.username IN ('mahasiswa.a', 'mahasiswa.b', 'mahasiswa.baru');

INSERT IGNORE INTO academic_advisors (student_id, term_id, lecturer_id)
SELECT s.id, t.id, pa.id FROM students s JOIN users u ON u.id = s.user_id
JOIN academic_terms t ON t.label IN ('2026/2027 Ganjil', '2026/2027 Genap')
JOIN users pa ON pa.username = 'dosen' AND pa.role = 'lecturer'
WHERE u.username IN ('mahasiswa.a', 'mahasiswa.b', 'mahasiswa.baru');

INSERT IGNORE INTO academic_classes (term_id, course_id, lecturer_id, section, weekday, starts_at, ends_at, room, capacity)
SELECT t.id, c.id, u.id, x.section, x.weekday, x.starts_at, x.ends_at, x.room, x.capacity
FROM (
    SELECT 'TI-REF-001' AS code, '2026/2027 Ganjil' AS term, 'dosen' AS teacher, 'A' AS section, 1 AS weekday, '08:00:00' AS starts_at, '10:00:00' AS ends_at, 'Ruang TI 1' AS room, 30 AS capacity
    UNION ALL SELECT 'TI-REF-002', '2026/2027 Ganjil', 'dosen.b', 'A', 2, '08:00:00', '10:00:00', 'Ruang TI 2', 30
    UNION ALL SELECT 'TI-REF-003', '2026/2027 Ganjil', 'dosen', 'A', 3, '08:00:00', '10:00:00', 'Ruang TI 3', 30
    UNION ALL SELECT 'TI-REF-004', '2026/2027 Ganjil', 'dosen.b', 'A', 4, '08:00:00', '10:00:00', 'Ruang TI 4', 30
    UNION ALL SELECT 'TI-REF-005', '2026/2027 Ganjil', 'dosen', 'A', 5, '08:00:00', '10:00:00', 'Ruang TI 5', 30
    UNION ALL SELECT 'TI-REF-006', '2026/2027 Ganjil', 'dosen.b', 'A', 1, '13:00:00', '15:00:00', 'Ruang TI 6', 30
    UNION ALL SELECT 'TI-REF-007', '2026/2027 Ganjil', 'dosen', 'A', 2, '13:00:00', '15:00:00', 'Ruang TI 7', 30
    UNION ALL SELECT 'TI-REF-008', '2026/2027 Ganjil', 'dosen.b', 'A', 3, '13:00:00', '15:00:00', 'Ruang TI 8', 30
    UNION ALL SELECT 'TI-REF-027', '2026/2027 Genap', 'dosen', 'A', 1, '08:00:00', '10:00:00', 'Ruang TI 1', 30
    UNION ALL SELECT 'TI-REF-028', '2026/2027 Genap', 'dosen.b', 'A', 2, '08:00:00', '10:00:00', 'Ruang TI 2', 30
    UNION ALL SELECT 'TI-REF-029', '2026/2027 Genap', 'dosen', 'A', 3, '08:00:00', '10:00:00', 'Ruang TI 3', 30
    UNION ALL SELECT 'TI-REF-030', '2026/2027 Genap', 'dosen.b', 'A', 4, '08:00:00', '10:00:00', 'Ruang TI 4', 30
    UNION ALL SELECT 'TI-REF-031', '2026/2027 Genap', 'dosen', 'A', 5, '08:00:00', '10:00:00', 'Ruang TI 5', 1
    UNION ALL SELECT 'TI-REF-032', '2026/2027 Genap', 'dosen.b', 'A', 1, '13:00:00', '15:00:00', 'Ruang TI 6', 30
    UNION ALL SELECT 'TI-REF-033', '2026/2027 Genap', 'dosen', 'A', 2, '13:00:00', '15:00:00', 'Ruang TI 7', 30
    UNION ALL SELECT 'TI-REF-034', '2026/2027 Genap', 'dosen.b', 'A', 3, '13:00:00', '15:00:00', 'Lab TI 8', 30
    UNION ALL SELECT 'TI-REF-035', '2026/2027 Genap', 'dosen', 'A', 4, '13:00:00', '15:00:00', 'Lab TI 9', 30
    UNION ALL SELECT 'TI-REF-036', '2026/2027 Genap', 'dosen.b', 'A', 5, '13:00:00', '15:00:00', 'Lab TI 10', 30
    UNION ALL SELECT 'TI-REF-031', '2026/2027 Genap', 'dosen.b', 'B', 2, '10:00:00', '12:00:00', 'Lab TI 2', 30
) x
JOIN academic_terms t ON t.label = x.term
JOIN academic_courses c ON c.code = x.code
JOIN users u ON u.username = x.teacher AND u.role = 'lecturer';

INSERT IGNORE INTO academic_classes (term_id, course_id, lecturer_id, section, weekday, starts_at, ends_at, room, capacity)
SELECT t.id, c.id, u.id, 'ARSIP', x.weekday, '09:00:00', '11:00:00', 'Ruang historis demo', 40
FROM (
    SELECT 'TI-REF-001' AS code, '2025/2026 Ganjil' AS term, 1 AS weekday
    UNION ALL SELECT 'TI-REF-002', '2025/2026 Ganjil', 2
    UNION ALL SELECT 'TI-REF-004', '2025/2026 Ganjil', 3
    UNION ALL SELECT 'TI-REF-008', '2025/2026 Ganjil', 4
    UNION ALL SELECT 'TI-REF-020', '2026/2027 Ganjil', 5
    UNION ALL SELECT 'TI-REF-023', '2026/2027 Ganjil', 1
    UNION ALL SELECT 'TI-REF-024', '2026/2027 Ganjil', 2
) x
JOIN academic_terms t ON t.label = x.term
JOIN academic_courses c ON c.code = x.code
JOIN users u ON u.username = 'dosen' AND u.role = 'lecturer';

INSERT IGNORE INTO krs_plans (student_id, term_id, finalized_at, review_status)
SELECT s.id, t.id, IF(t.label = '2025/2026 Ganjil', '2025-08-20 09:00:00','2026-08-20 09:00:00'), 'approved'
FROM students s JOIN users u ON u.id = s.user_id
JOIN academic_terms t ON t.label IN ('2025/2026 Ganjil','2026/2027 Ganjil')
WHERE u.username = 'mahasiswa.a';

INSERT IGNORE INTO krs_items (plan_id, class_id, grade_draft, grade_published, published_at)
SELECT p.id, cls.id, x.grade, x.grade, IF(t.label = '2025/2026 Ganjil', '2026-01-08 10:00:00', '2026-12-10 13:00:00')
FROM (
    SELECT 'TI-REF-001' AS code, '2025/2026 Ganjil' AS term, 'A' AS grade
    UNION ALL SELECT 'TI-REF-002', '2025/2026 Ganjil', 'B+'
    UNION ALL SELECT 'TI-REF-004', '2025/2026 Ganjil', 'B'
    UNION ALL SELECT 'TI-REF-008', '2025/2026 Ganjil', 'A'
    UNION ALL SELECT 'TI-REF-020', '2026/2027 Ganjil', 'B+'
    UNION ALL SELECT 'TI-REF-023', '2026/2027 Ganjil', 'A'
    UNION ALL SELECT 'TI-REF-024', '2026/2027 Ganjil', 'B+'
) x
JOIN academic_terms t ON t.label = x.term
JOIN academic_courses c ON c.code = x.code
JOIN academic_classes cls ON cls.term_id = t.id AND cls.course_id = c.id AND cls.section = 'ARSIP'
JOIN krs_plans p ON p.term_id = t.id AND p.finalized_at IS NOT NULL
JOIN students s ON s.id = p.student_id
JOIN users u ON u.id = s.user_id AND u.username = 'mahasiswa.a';

COMMIT;
