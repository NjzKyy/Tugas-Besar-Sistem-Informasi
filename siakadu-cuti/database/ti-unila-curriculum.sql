SET NAMES utf8mb4;
START TRANSACTION;
-- Referensi kurikulum publik program studi. Kode TI-REF adalah pengenal internal demo.
INSERT IGNORE INTO academic_curricula (code, title, source_url, target_credits) VALUES
('TI-UNILA-PUBLIK', 'Referensi kurikulum publik Unila', 'https://if.unila.ac.id/mata-kuliah/', 144);

INSERT IGNORE INTO academic_courses (code, name, credits) VALUES
('TI-REF-001', 'Pendidikan Agama', 3),
('TI-REF-002', 'Bahasa Indonesia', 3),
('TI-REF-003', 'Bahasa Inggris', 3),
('TI-REF-004', 'Kalkulus 1', 3),
('TI-REF-005', 'Fisika Dasar', 2),
('TI-REF-006', 'Probabilitas dan Statistika', 2),
('TI-REF-007', 'Pengenalan Teknologi Informasi', 2),
('TI-REF-008', 'Algoritma dan Pemrograman 1', 3),
('TI-REF-009', 'Pendidikan Kewarganegaraan', 3),
('TI-REF-010', 'Bahasa Inggris Teknik', 2),
('TI-REF-011', 'Kalkulus 2', 3),
('TI-REF-012', 'Dasar Elektronika', 3),
('TI-REF-013', 'Metode Numerik', 3),
('TI-REF-014', 'Sistem Informasi', 2),
('TI-REF-015', 'Algoritma dan Pemrograman 2', 3),
('TI-REF-016', 'Praktikum Fisika Dasar', 1),
('TI-REF-017', 'Praktikum Algoritma dan Pemrograman 1', 1),
('TI-REF-018', 'Pengetahuan Lingkungan', 2),
('TI-REF-019', 'Matematika Diskrit', 3),
('TI-REF-020', 'Elektronika Dijital', 2),
('TI-REF-021', 'Antar Muka dan Periferal', 2),
('TI-REF-022', 'Kecerdasan Buatan', 3),
('TI-REF-023', 'Rekayasa Perangkat Lunak 1', 3),
('TI-REF-024', 'Struktur Data', 3),
('TI-REF-025', 'Praktikum Dasar Elektronika', 1),
('TI-REF-026', 'Praktikum Algoritma dan Pemrograman 2', 1),
('TI-REF-027', 'Interaksi Manusia dan Komputer', 3),
('TI-REF-028', 'Organisasi dan Arsitektur Komputer', 3),
('TI-REF-029', 'Jaringan Komputer 1', 2),
('TI-REF-030', 'Ekonomi Teknik', 2),
('TI-REF-031', 'Sistem Basis Data', 2),
('TI-REF-032', 'Teori Bahasa dan Otomata', 3),
('TI-REF-033', 'Pemrograman Berorientasi Objek', 3),
('TI-REF-034', 'Praktikum Elektronika Dijital', 1),
('TI-REF-035', 'Praktikum Rekayasa Perangkat Lunak', 1),
('TI-REF-036', 'Praktikum Struktur Data', 1),
('TI-REF-037', 'Etika Profesi', 3),
('TI-REF-038', 'Sistem Operasi', 3),
('TI-REF-039', 'Jaringan Komputer 2', 3),
('TI-REF-040', 'Sistem Paralel dan Terdistribusi', 2),
('TI-REF-041', 'Pengolahan Citra', 2),
('TI-REF-042', 'Praktikum Jaringan Komputer 1', 1),
('TI-REF-043', 'Praktikum Sistem Basis Data', 1),
('TI-REF-044', 'Praktikum Pemrograman Berorientasi Objek', 1),
('TI-REF-045', 'Sistem Multimedia', 3),
('TI-REF-046', 'Praktikum Sistem Operasi', 1),
('TI-REF-047', 'Praktikum Jaringan Komputer 2', 1),
('TI-REF-048', 'Kewirausahaan', 2),
('TI-REF-049', 'Kapita Selekta', 2),
('TI-REF-050', 'Metodologi Penelitian', 2),
('TI-REF-051', 'Praktek Kerja Lapangan', 3),
('TI-REF-052', 'Kuliah Kerja Nyata', 3),
('TI-REF-053', 'Seminar Usul', 1),
('TI-REF-054', 'Seminar Hasil', 1),
('TI-REF-055', 'Tugas Akhir', 4),
('TI-REF-056', 'Green Computing', 3),
('TI-REF-057', 'Sistem Terintegrasi', 3),
('TI-REF-058', 'Otomasi Industri', 3),
('TI-REF-059', 'Mekatronika', 3),
('TI-REF-060', 'Pemrograman Mikro', 3),
('TI-REF-061', 'Praktikum Sistem Komputer', 1),
('TI-REF-062', 'Pemrograman Web', 3),
('TI-REF-063', 'Rekayasa Perangkat Lunak 2', 3),
('TI-REF-064', 'Sistem Informasi Manajemen', 3),
('TI-REF-065', 'Sistem Informasi Bergerak', 3),
('TI-REF-066', 'Manajemen Proyek Perangkat Lunak', 3),
('TI-REF-067', 'Praktikum Pemrograman Web', 1),
('TI-REF-068', 'Data Mining dan Data Warehouse', 3),
('TI-REF-069', 'Sistem Manajemen Pengetahuan', 3),
('TI-REF-070', 'Tata Kelola Teknologi Informasi', 3),
('TI-REF-071', 'Manajemen Proyek Teknologi Informasi', 3),
('TI-REF-072', 'Manajemen Resiko', 3),
('TI-REF-073', 'Praktikum Data Mining dan Data Warehouse', 1),
('TI-REF-074', 'Kriptografi', 3),
('TI-REF-075', 'Etika & Hukum Cyber', 3),
('TI-REF-076', 'Sistem Komputer Nirkabel dan Bergerak', 3),
('TI-REF-077', 'User Experience', 3),
('TI-REF-078', 'Perancangan Sistem Digital', 3),
('TI-REF-079', 'Pengembangan Aplikasi Enterprise', 3),
('TI-REF-080', 'Sistem Pakar', 3),
('TI-REF-081', 'Sistem Penunjang Keputusan', 3),
('TI-REF-082', 'Cloud Computing', 3),
('TI-REF-083', 'Augmented Reality dan Virtual Reality', 3),
('TI-REF-084', 'Semantik Web', 3),
('TI-REF-085', 'Internet of Things', 3),
('TI-REF-086', 'Keamanan Komputer', 3);

INSERT IGNORE INTO curriculum_courses (curriculum_id, course_id, semester_number, category, track, schedule_note)
SELECT curriculum.id, course.id, x.semester_no, x.category, x.track, x.note
FROM (
    SELECT 'TI-REF-001' AS code, 1 AS semester_no, 'core' AS category, '' AS track, NULL AS note
    UNION ALL SELECT 'TI-REF-002', 1, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-003', 1, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-004', 1, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-005', 1, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-006', 1, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-007', 1, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-008', 1, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-009', 2, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-010', 2, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-011', 2, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-012', 2, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-013', 2, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-014', 2, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-015', 2, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-016', 2, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-017', 2, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-018', 3, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-019', 3, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-020', 3, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-021', 3, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-022', 3, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-023', 3, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-024', 3, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-025', 3, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-026', 3, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-027', 4, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-028', 4, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-029', 4, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-030', 4, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-031', 4, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-032', 4, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-033', 4, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-034', 4, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-035', 4, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-036', 4, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-037', 5, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-038', 5, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-039', 5, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-040', 5, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-041', 5, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-042', 5, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-043', 5, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-044', 5, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-045', 6, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-046', 6, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-047', 6, 'lab', '', NULL
    UNION ALL SELECT 'TI-REF-048', 7, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-049', 7, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-050', 7, 'core', '', NULL
    UNION ALL SELECT 'TI-REF-051', 7, 'field', '', 'Jadwal mengikuti pelaksanaan di lapangan'
    UNION ALL SELECT 'TI-REF-052', 7, 'field', '', 'Jadwal mengikuti pelaksanaan di lapangan'
    UNION ALL SELECT 'TI-REF-053', 8, 'final', '', NULL
    UNION ALL SELECT 'TI-REF-054', 8, 'final', '', NULL
    UNION ALL SELECT 'TI-REF-055', 8, 'final', '', NULL
    UNION ALL SELECT 'TI-REF-056', 5, 'concentration', 'Sistem Komputer', NULL
    UNION ALL SELECT 'TI-REF-057', 6, 'concentration', 'Sistem Komputer', NULL
    UNION ALL SELECT 'TI-REF-058', 6, 'concentration', 'Sistem Komputer', NULL
    UNION ALL SELECT 'TI-REF-059', 6, 'concentration', 'Sistem Komputer', NULL
    UNION ALL SELECT 'TI-REF-060', 6, 'concentration', 'Sistem Komputer', NULL
    UNION ALL SELECT 'TI-REF-061', 6, 'concentration', 'Sistem Komputer', NULL
    UNION ALL SELECT 'TI-REF-062', 5, 'concentration', 'Rekayasa Perangkat Lunak', NULL
    UNION ALL SELECT 'TI-REF-063', 6, 'concentration', 'Rekayasa Perangkat Lunak', NULL
    UNION ALL SELECT 'TI-REF-064', 6, 'concentration', 'Rekayasa Perangkat Lunak', NULL
    UNION ALL SELECT 'TI-REF-065', 6, 'concentration', 'Rekayasa Perangkat Lunak', NULL
    UNION ALL SELECT 'TI-REF-066', 6, 'concentration', 'Rekayasa Perangkat Lunak', NULL
    UNION ALL SELECT 'TI-REF-067', 6, 'concentration', 'Rekayasa Perangkat Lunak', NULL
    UNION ALL SELECT 'TI-REF-068', 5, 'concentration', 'Teknologi Informasi', NULL
    UNION ALL SELECT 'TI-REF-069', 6, 'concentration', 'Teknologi Informasi', NULL
    UNION ALL SELECT 'TI-REF-070', 6, 'concentration', 'Teknologi Informasi', NULL
    UNION ALL SELECT 'TI-REF-071', 6, 'concentration', 'Teknologi Informasi', NULL
    UNION ALL SELECT 'TI-REF-072', 6, 'concentration', 'Teknologi Informasi', NULL
    UNION ALL SELECT 'TI-REF-073', 6, 'concentration', 'Teknologi Informasi', NULL
    UNION ALL SELECT 'TI-REF-074', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-075', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-064', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-076', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-077', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-078', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-079', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-080', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-081', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-082', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-068', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-083', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-084', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-085', 7, 'elective', '', NULL
    UNION ALL SELECT 'TI-REF-086', 7, 'elective', '', NULL
) x
JOIN academic_courses course ON course.code = x.code
JOIN academic_curricula curriculum ON curriculum.code = 'TI-UNILA-PUBLIK';

-- Praktikum bertanda bintang pada sumber mengikuti mata kuliah teori terkait.
INSERT IGNORE INTO curriculum_requirements (curriculum_id, course_id, prior_course_id)
SELECT curriculum.id, course.id, prior.id
FROM (
    SELECT 'TI-REF-016' AS code, 'TI-REF-005' AS prior_code
    UNION ALL SELECT 'TI-REF-017', 'TI-REF-008'
    UNION ALL SELECT 'TI-REF-025', 'TI-REF-012'
    UNION ALL SELECT 'TI-REF-026', 'TI-REF-015'
    UNION ALL SELECT 'TI-REF-034', 'TI-REF-020'
    UNION ALL SELECT 'TI-REF-035', 'TI-REF-023'
    UNION ALL SELECT 'TI-REF-036', 'TI-REF-024'
    UNION ALL SELECT 'TI-REF-042', 'TI-REF-029'
    UNION ALL SELECT 'TI-REF-043', 'TI-REF-031'
    UNION ALL SELECT 'TI-REF-044', 'TI-REF-033'
    UNION ALL SELECT 'TI-REF-046', 'TI-REF-038'
    UNION ALL SELECT 'TI-REF-047', 'TI-REF-039'
) x
JOIN academic_courses course ON course.code = x.code
JOIN academic_courses prior ON prior.code = x.prior_code
JOIN academic_curricula curriculum ON curriculum.code = 'TI-UNILA-PUBLIK';
COMMIT;
