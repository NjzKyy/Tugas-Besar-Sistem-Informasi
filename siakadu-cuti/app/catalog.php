<?php
declare(strict_types=1);

const CATALOG_TABS = [
    'terms' => 'Semester', 'courses' => 'Mata Kuliah', 'classes' => 'Kelas dan Jadwal',
    'curricula' => 'Versi Kurikulum', 'advisors' => 'Penugasan PA',
];

function catalog_tab(): string
{
    $tab = $_GET['tab'] ?? 'classes';
    if (!is_string($tab) || !isset(CATALOG_TABS[$tab])) {
        throw new AccessDenied();
    }
    return $tab;
}

function catalog_text(string $key, int $length): string
{
    $value = post_text($key);
    if ($value === '' || mb_strlen($value) > $length) {
        throw new FormError('Lengkapi kolom wajib dan periksa panjang isian.');
    }
    return $value;
}

function local_datetime(string $key): ?string
{
    $input = post_text($key);
    if ($input === '') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $input);
    if (!$date || $date->format('Y-m-d\TH:i') !== $input) {
        throw new FormError('Tanggal dan jam periode KRS tidak valid.');
    }
    return $date->format('Y-m-d H:i:s');
}

function class_hour(string $key): string
{
    $value = post_text($key);
    if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $value)) {
        throw new FormError('Isi jam mulai dan selesai dengan format jam yang valid.');
    }
    return $value . ':00';
}

function catalog_edit_id(): ?int
{
    if (!array_key_exists('edit', $_GET)) {
        return null;
    }
    return positive_number($_GET['edit']) ?? throw new AccessDenied();
}

function save_catalog_term(?int $id): string
{
    $credits = required_number('max_credits', 40);
    $opens = local_datetime('opens');
    $closes = local_datetime('closes');
    $leave = post_text('allow_leave') === '1' ? 1 : 0;
    if (($opens === null) !== ($closes === null) || ($opens && $opens >= $closes)) {
        throw new FormError('Isi awal dan akhir periode KRS. Akhir harus setelah waktu pembukaan.');
    }
    if ($id !== null) {
        lock_term($id);
        query('UPDATE academic_terms SET max_credits = ?, krs_opens_at = ?, krs_closes_at = ?, allow_leave = ? WHERE id = ?',
            [$credits, $opens, $closes, $leave, $id]);
    } else {
        $label = catalog_text('label', 30);
        if (!preg_match('/^(20[0-9]{2})\/(20[0-9]{2}) (Ganjil|Genap)$/D', $label, $years) || (int) $years[2] !== (int) $years[1] + 1) {
            throw new FormError('Gunakan format semester seperti 2027/2028 Ganjil.');
        }
        query('INSERT INTO academic_terms (label, max_credits, krs_opens_at, krs_closes_at, allow_leave) VALUES (?, ?, ?, ?, ?)',
            [$label, $credits, $opens, $closes, $leave]);
    }
    return 'Data semester disimpan.';
}

function save_catalog_course(?int $id): string
{
    $code = strtoupper(catalog_text('code', 20));
    $name = catalog_text('name', 100);
    $credits = required_number('credits', 12);
    if ($id === null) {
        query('INSERT INTO academic_courses (code, name, credits) VALUES (?, ?, ?)', [$code, $name, $credits]);
        return 'Mata kuliah ditambahkan.';
    }
    $current = query('SELECT * FROM academic_courses WHERE id = ? FOR UPDATE', [$id])->fetch();
    if (!$current) {
        throw new AccessDenied();
    }
    if (($code !== $current['code'] || $credits !== (int) $current['credits'])
        && query('SELECT 1 FROM academic_classes WHERE course_id = ? LIMIT 1', [$id])->fetchColumn()) {
        throw new FormError('Kode dan SKS terkunci setelah mata kuliah ditawarkan dalam kelas.');
    }
    query('UPDATE academic_courses SET code = ?, name = ?, credits = ? WHERE id = ?', [$code, $name, $credits, $id]);
    return 'Mata kuliah diperbarui.';
}

function save_catalog_class(int $termId, ?int $id): string
{
    lock_term($termId);
    $section = strtoupper(catalog_text('section', 20));
    $day = required_number('weekday', 7);
    $start = class_hour('starts_at');
    $end = class_hour('ends_at');
    $room = catalog_text('room', 40);
    $capacity = required_number('capacity', 500);
    $lecturer = required_number('lecturer_id', 4294967295);
    if ($start >= $end) {
        throw new FormError('Jam selesai harus setelah jam mulai.');
    }
    if (!query("SELECT 1 FROM users WHERE id = ? AND role = 'lecturer'", [$lecturer])->fetchColumn()) {
        throw new FormError('Pilih akun dosen yang tersedia.');
    }
    $values = [$lecturer, $section, $day, $start, $end, $room, $capacity];
    if ($id === null) {
        $course = required_number('course_id', 4294967295);
        if (!query('SELECT id FROM academic_courses WHERE id = ? FOR UPDATE', [$course])->fetchColumn()) {
            throw new FormError('Pilih mata kuliah yang tersedia.');
        }
        query('INSERT INTO academic_classes (lecturer_id, section, weekday, starts_at, ends_at, room, capacity, term_id, course_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$values, $termId, $course]);
        return 'Kelas dan jadwal ditambahkan.';
    }
    $current = query('SELECT * FROM academic_classes WHERE id = ? AND term_id = ? FOR UPDATE', [$id, $termId])->fetch();
    if (!$current) {
        throw new AccessDenied();
    }
    if ($capacity < count(class_roster($id))) {
        throw new FormError('Kuota tidak bisa lebih kecil dari jumlah peserta yang sudah finalisasi.');
    }
    if (($day !== (int) $current['weekday'] || $start !== $current['starts_at'] || $end !== $current['ends_at'])
        && query('SELECT 1 FROM krs_items i JOIN krs_plans p ON p.id = i.plan_id
            JOIN krs_items other ON other.plan_id = i.plan_id AND other.class_id <> i.class_id
            JOIN academic_classes c ON c.id = other.class_id
            WHERE i.class_id = ? AND p.finalized_at IS NOT NULL AND c.weekday = ?
            AND c.starts_at < ? AND c.ends_at > ? LIMIT 1', [$id, $day, $end, $start])->fetchColumn()) {
        throw new FormError('Perubahan jam membuat jadwal peserta KRS final bentrok.');
    }
    query('UPDATE academic_classes SET lecturer_id = ?, section = ?, weekday = ?, starts_at = ?, ends_at = ?, room = ?, capacity = ?
        WHERE id = ?', [...$values, $id]);
    return 'Data kelas diperbarui. Jadwal mahasiswa ikut diperbarui.';
}

function save_catalog(array $user, string $action, int $termId, ?int $edit): string
{
    require_role($user, 'staff');
    try {
        return academic_transaction(static fn() => match ($action) {
            'save_terms' => save_catalog_term($edit),
            'save_courses' => save_catalog_course($edit),
            'save_classes' => save_catalog_class($termId, $edit),
            'save_curricula' => save_curriculum($edit),
            'save_advisors' => save_advisor_assignment($termId),
            default => throw new AccessDenied(),
        });
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            throw new FormError('Ada data dengan kode, semester, atau nama kelas yang sama.');
        }
        throw $error;
    }
}

function save_curriculum(?int $id): string
{
    $code = strtoupper(catalog_text('code', 24));
    $title = catalog_text('title', 120);
    $source = catalog_text('source', 255);
    $credits = required_number('target_credits', 250);
    if (!filter_var($source, FILTER_VALIDATE_URL) || !in_array(parse_url($source, PHP_URL_SCHEME), ['http', 'https'], true)) {
        throw new FormError('Gunakan URL sumber kurikulum yang valid.');
    }
    if ($id !== null) {
        if (!query('SELECT id FROM academic_curricula WHERE id = ? FOR UPDATE', [$id])->fetchColumn()) {
            throw new AccessDenied();
        }
        query('UPDATE academic_curricula SET code = ?, title = ?, source_url = ?, target_credits = ? WHERE id = ?',
            [$code, $title, $source, $credits, $id]);
        return 'Informasi versi kurikulum diperbarui.';
    }
    $origin = required_number('copy_from', 4294967295);
    if (!query('SELECT id FROM academic_curricula WHERE id = ? FOR UPDATE', [$origin])->fetchColumn()) {
        throw new FormError('Pilih versi kurikulum yang akan disalin.');
    }
    query('INSERT INTO academic_curricula (code, title, source_url, target_credits) VALUES (?, ?, ?, ?)',
        [$code, $title, $source, $credits]);
    $newId = (int) db()->lastInsertId();
    query('INSERT INTO curriculum_courses (curriculum_id, course_id, official_code, semester_number, category, track, schedule_note)
        SELECT ?, course_id, official_code, semester_number, category, track, schedule_note
        FROM curriculum_courses WHERE curriculum_id = ?', [$newId, $origin]);
    query('INSERT INTO curriculum_requirements (curriculum_id, course_id, prior_course_id)
        SELECT ?, course_id, prior_course_id FROM curriculum_requirements WHERE curriculum_id = ?', [$newId, $origin]);
    return 'Versi kurikulum baru disalin.';
}

function save_advisor_assignment(int $termId): string
{
    $term = lock_term($termId);
    $studentId = required_number('student_id', 4294967295);
    $lecturerId = required_number('lecturer_id', 4294967295);
    if (!query('SELECT id FROM students WHERE id = ? FOR UPDATE', [$studentId])->fetchColumn()
        || !query("SELECT id FROM users WHERE id = ? AND role = 'lecturer'", [$lecturerId])->fetchColumn()) {
        throw new FormError('Pilih mahasiswa dan akun dosen yang tersedia.');
    }
    if (post_text('set_profile') === '1') {
        $year = required_number('entry_year', 2099);
        $curriculumId = required_number('curriculum_id', 4294967295);
        $termIndex = academic_term_index($term['label']);
        if ($year < 2000 || $termIndex === null || $termIndex < $year * 2
            || !query('SELECT id FROM academic_curricula WHERE id = ?', [$curriculumId])->fetchColumn()) {
            throw new FormError('Periksa angkatan, versi kurikulum, dan semester aktif.');
        }
        query('INSERT INTO student_academic_profiles (student_id, curriculum_id, entry_year, current_term_id)
            VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE curriculum_id = ?, entry_year = ?, current_term_id = ?',
            [$studentId, $curriculumId, $year, $termId, $curriculumId, $year, $termId]);
    }
    query('INSERT INTO academic_advisors (student_id, term_id, lecturer_id) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE lecturer_id = ?', [$studentId, $termId, $lecturerId, $lecturerId]);
    return 'Penugasan PA disimpan.';
}

