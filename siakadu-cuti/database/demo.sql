-- Import into a fresh database after schema.sql.
SET NAMES utf8mb4;
START TRANSACTION;
INSERT INTO users (id, username, password_hash, name, role) VALUES
(1, 'mahasiswa.a', '$2y$12$Ccj7VXoRLaiJV9AX.xvn5e5cyQ98p864jJYcf0nhvYeBh3l9Bplpi', 'Aulia Pradana', 'student'),
(2, 'mahasiswa.b', '$2y$12$qznj.epvm7lLh7Do8Zvnpe9VlQ34hnucgW4ODnhR.JA/TF/RgpSmm', 'Bagas Setiawan', 'student'),
(3, 'staf', '$2y$12$Fpmp0G9LiGSCLXwRqBdsbO63dn9WkivNLcbqO/cpEF68hTuuD..WC', 'Nadia Anindya', 'staff'),
(4, 'kaprodi', '$2y$12$D3VoJne5HosVDIZTkM.o4uBtLmTL5ZLWG1Im5gnlXHd05hEtSv39q', 'Dimas Prakoso', 'head'),
(5, 'operator', '$2y$12$XU1uG1.ch84.bp0tl8T38OSGRWyPj/hrTCu7whfDeAfYFpoE1uAIK', 'Indra Mahendra', 'operator');

INSERT INTO students (id, user_id, npm, academic_status, has_arrears) VALUES
(1, 1, '2600000001', 'active', FALSE),
(2, 2, '2600000002', 'active', FALSE);

-- Pengajuan selesai berasal dari semester lampau. Kedua akun aktif pada semester demo.
INSERT INTO leave_requests
(id, student_id, semester, reason, status, created_at, sk_archived_at, academic_updated_at) VALUES
(1, 1, '2025/2026 Genap', 'Cuti satu semester untuk keperluan keluarga.', 'completed',
 '2026-01-19 09:10:00', '2026-01-20 13:30:00', '2026-01-20 14:05:00'),
(2, 2, '2026/2027 Ganjil', 'Pengajuan cuti karena kebutuhan pribadi.', 'staff_rejected',
 '2026-07-20 10:20:00', NULL, NULL);

INSERT INTO request_files (id, request_id, kind, storage_name, display_name, size_bytes) VALUES
(1, 1, 'form', 'demo-formulir.pdf', 'formulir-cuti-contoh.pdf', 988),
(2, 1, 'payment', 'demo-ukt.pdf', 'bukti-ukt-contoh.pdf', 976),
(3, 1, 'decree', 'demo-sk.pdf', 'sk-cuti-contoh.pdf', 986),
(4, 2, 'form', 'demo-formulir.pdf', 'formulir-cuti-contoh.pdf', 988),
(5, 2, 'payment', 'demo-ukt.pdf', 'bukti-ukt-contoh.pdf', 976);

INSERT INTO request_history (request_id, actor_id, event, note, created_at) VALUES
(1, 1, 'submitted', NULL, '2026-01-19 09:10:00'),
(1, 3, 'staff_forwarded', 'Berkas lengkap dan tidak ada tunggakan.', '2026-01-19 11:00:00'),
(1, 4, 'head_approved', 'Cuti satu semester disetujui.', '2026-01-20 13:15:00'),
(1, 4, 'decree_archived', NULL, '2026-01-20 13:30:00'),
(1, 5, 'academic_updated', NULL, '2026-01-20 14:05:00'),
(1, 5, 'completed', NULL, '2026-01-20 14:05:00'),
(2, 2, 'submitted', NULL, '2026-07-20 10:20:00'),
(2, 3, 'staff_rejected', 'Formulir cuti belum ditandatangani.', '2026-07-20 13:20:00');
COMMIT;

