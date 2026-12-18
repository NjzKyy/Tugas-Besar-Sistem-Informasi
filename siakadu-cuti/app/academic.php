<?php
declare(strict_types=1);

const ACADEMIC_ROUTES = [
    'krs' => ['student', 'Kartu Rencana Studi'],
    'schedule' => ['student', 'Jadwal Kuliah'],
    'khs' => ['student', 'Nilai dan KHS'],
    'curriculum' => ['student', 'Kurikulum Prodi'],
    'transcript' => ['student', 'Transkrip Sementara'],
    'krsprint' => ['student', 'Cetak KRS'],
    'academic' => ['staff', 'Kelola Akademik'],
    'grades' => ['lecturer', 'Nilai Kelas'],
    'advising' => ['lecturer', 'Persetujuan KRS'],
];
const WEEKDAYS = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const GRADE_POINTS = ['A' => 4, 'B+' => 3.5, 'B' => 3, 'C+' => 2.5, 'C' => 2, 'D' => 1, 'E' => 0];

function require_role(array $user, string $role): void
{
    if ($user['role'] !== $role) {
        throw new AccessDenied();
    }
}

function positive_number(mixed $value, int $max = 4294967295): ?int
{
    if (!is_int($value) && !is_string($value)) {
        return null;
    }
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
    return $number === false ? null : $number;
}

function required_number(string $field, int $max): int
{
    return positive_number(post_text($field), $max) ?? throw new FormError('Isi angka yang valid pada semua kolom wajib.');
}

function term_list(): array
{
    return query('SELECT * FROM academic_terms ORDER BY label DESC')->fetchAll();
}

function leave_terms(): array
{
    return query('SELECT label FROM academic_terms WHERE allow_leave = TRUE ORDER BY label')->fetchAll(PDO::FETCH_COLUMN);
}

function krs_is_open(array $term): bool
{
    $now = date('Y-m-d H:i:s');
    return $term['krs_opens_at'] !== null && $term['krs_closes_at'] !== null
        && $term['krs_opens_at'] <= $now && $now < $term['krs_closes_at'];
}

function selected_term(array $terms, ?int $preferred = null): ?array
{
    if (array_key_exists('term', $_GET)) {
        $id = positive_number($_GET['term']);
        foreach ($terms as $term) {
            if ($id === (int) $term['id']) {
                return $term;
            }
        }
        throw new AccessDenied();
    }
    if ($preferred !== null) {
        foreach ($terms as $term) {
            if ($preferred === (int) $term['id']) {
                return $term;
            }
        }
    }
    foreach ($terms as $term) {
        if (krs_is_open($term)) {
            return $term;
        }
    }
    return $terms[0] ?? null;
}

function student_on_leave(int $studentId, string $label): bool
{
    return (bool) query('SELECT 1 FROM leave_requests WHERE student_id = ? AND semester = ?
        AND academic_updated_at IS NOT NULL', [$studentId, $label])->fetchColumn();
}

const CLASS_SELECT = 'SELECT c.*, x.code, x.name AS course_name, x.credits, u.name AS lecturer_name,
    t.label AS term_label,
    (SELECT COUNT(*) FROM krs_items r INNER JOIN krs_plans p ON p.id = r.plan_id
        WHERE r.class_id = c.id AND p.finalized_at IS NOT NULL) AS enrolled
    FROM academic_classes c JOIN academic_courses x ON x.id = c.course_id
    JOIN users u ON u.id = c.lecturer_id JOIN academic_terms t ON t.id = c.term_id';

function classes_for_term(int $termId): array
{
    return query(CLASS_SELECT . ' WHERE c.term_id = ? ORDER BY c.weekday, c.starts_at, x.code, c.section', [$termId])->fetchAll();
}

function plan_items(int $planId): array
{
    return query('SELECT i.id AS item_id, i.grade_published, c.*, x.code, x.name AS course_name, x.credits,
        u.name AS lecturer_name FROM krs_items i JOIN academic_classes c ON c.id = i.class_id
        JOIN academic_courses x ON x.id = c.course_id JOIN users u ON u.id = c.lecturer_id
        WHERE i.plan_id = ? ORDER BY c.weekday, c.starts_at, x.code', [$planId])->fetchAll();
}

function class_time(array $class): string
{
    return substr($class['starts_at'], 0, 5) . '–' . substr($class['ends_at'], 0, 5);
}

function academic_transaction(callable $operation): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $operation();
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function lock_term(int $termId): array
{
    $term = query('SELECT * FROM academic_terms WHERE id = ? FOR UPDATE', [$termId])->fetch();
    if (!$term) {
        throw new AccessDenied();
    }
    return $term;
}

function validate_krs(array $selected, array $catalog, array $term): void
{
    $seen = [];
    $prior = [];
    $credits = 0;
    foreach ($selected as $item) {
        $class = $catalog[(int) $item['id']] ?? throw new FormError('Salah satu kelas tidak tersedia pada semester ini.');
        if (isset($seen[$class['course_id']])) {
            throw new FormError('Pilih satu kelas saja untuk setiap mata kuliah.');
        }
        if ($class['enrolled'] >= $class['capacity']) {
            throw new FormError('Kuota kelas ' . $class['code'] . ' ' . $class['section'] . ' sudah penuh.');
        }
        foreach ($prior as $other) {
            if ((int) $other['weekday'] === (int) $class['weekday']
                && $class['starts_at'] < $other['ends_at'] && $class['ends_at'] > $other['starts_at']) {
                throw new FormError('Jadwal ' . $class['course_name'] . ' bentrok dengan ' . $other['course_name'] . '.');
            }
        }
        $seen[$class['course_id']] = true;
        $prior[] = $class;
        $credits += (int) $class['credits'];
    }
    if ($credits > $term['max_credits']) {
        throw new FormError('Batas KRS semester ini adalah ' . $term['max_credits'] . ' SKS.');
    }
}

function save_krs(array $user, int $termId, string $action): string
{
    require_role($user, 'student');
    if (!in_array($action, ['krs_add', 'krs_remove', 'krs_submit'], true)) {
        throw new AccessDenied();
    }
    return academic_transaction(function () use ($user, $termId, $action): string {
        // Serialize finalization and staff edits within a term, including the last available seat.
        $term = lock_term($termId);
        // The cuti operator also locks the student before changing academic status.
        $student = query('SELECT id FROM students WHERE user_id = ? FOR UPDATE', [$user['id']])->fetch();
        if (!$student) {
            throw new AccessDenied();
        }
        if (student_on_leave((int) $student['id'], $term['label'])) {
            throw new FormError('KRS hanya bisa dibaca karena status akademik semester ini Cuti.');
        }
        if (!krs_is_open($term)) {
            throw new FormError('Periode pengisian KRS semester ini sudah ditutup atau belum dibuka.');
        }
        $profile = student_profile((int) $student['id']);
        if ($profile && (int) $profile['current_term_id'] !== $termId) {
            throw new FormError('Pengisian KRS hanya tersedia pada semester aktif akun ini.');
        }
        $plan = query('SELECT * FROM krs_plans WHERE student_id = ? AND term_id = ?', [$student['id'], $termId])->fetch();
        if ($plan && $plan['finalized_at'] !== null) {
            throw new FormError('KRS sudah disetujui.');
        }
        if ($plan && $plan['review_status'] === 'submitted') {
            throw new FormError('KRS sudah diajukan dan sedang ditinjau dosen PA.');
        }
        $selected = $plan ? plan_items((int) $plan['id']) : [];
        $chosen = array_column($selected, null, 'id');
        if ($action === 'krs_remove') {
            $classId = required_number('class_id', 4294967295);
            if (!isset($chosen[$classId])) {
                throw new AccessDenied();
            }
            query('DELETE FROM krs_items WHERE plan_id = ? AND class_id = ?', [$plan['id'], $classId]);
            return 'Kelas dihapus dari draf KRS.';
        }
        $catalog = array_column(classes_for_term($termId), null, 'id');
        if ($action === 'krs_add') {
            $classId = required_number('class_id', 4294967295);
            if (!isset(array_column(student_catalog((int) $student['id'], $termId), null, 'id')[$classId])) {
                throw new AccessDenied();
            }
            if (isset($chosen[$classId])) {
                throw new FormError('Kelas ini sudah ada di draf KRS.');
            }
            $chosen[$classId] = $catalog[$classId];
            validate_krs($chosen, $catalog, $term);
            validate_course_requirements((int) $student['id'], $term, $chosen);
            if (!$plan) {
                query('INSERT INTO krs_plans (student_id, term_id) VALUES (?, ?)', [$student['id'], $termId]);
                $plan = ['id' => db()->lastInsertId()];
            }
            query('INSERT INTO krs_items (plan_id, class_id) VALUES (?, ?)', [$plan['id'], $classId]);
            return 'Kelas ditambahkan ke draf KRS.';
        }
        if (!$chosen) {
            throw new FormError('Tambahkan minimal satu kelas sebelum mengajukan KRS.');
        }
        validate_krs($chosen, $catalog, $term);
        validate_course_requirements((int) $student['id'], $term, $chosen);
        if (!advisor_for((int) $student['id'], $termId)) {
            throw new FormError('Staf akademik perlu menetapkan dosen PA untuk semester ini.');
        }
        query("UPDATE krs_plans SET review_status = 'submitted' WHERE id = ?", [$plan['id']]);
        krs_event((int) $plan['id'], (int) $user['id'], 'submitted');
        return 'KRS diajukan ke dosen PA.';
    });
}

function lecturer_class(array $user, int $classId, bool $lock = false): array
{
    require_role($user, 'lecturer');
    $class = query(($lock ? 'SELECT * FROM academic_classes WHERE id = ? AND lecturer_id = ? FOR UPDATE'
        : CLASS_SELECT . ' WHERE c.id = ? AND c.lecturer_id = ?'), [$classId, $user['id']])->fetch();
    if (!$class) {
        throw new AccessDenied();
    }
    return $class;
}

function class_roster(int $classId): array
{
    return query('SELECT i.*, s.npm, u.name AS student_name FROM krs_items i
        JOIN krs_plans p ON p.id = i.plan_id JOIN students s ON s.id = p.student_id
        JOIN users u ON u.id = s.user_id WHERE i.class_id = ? AND p.finalized_at IS NOT NULL
        ORDER BY u.name, s.npm', [$classId])->fetchAll();
}

function save_grades(array $user, int $classId, string $action): string
{
    if (!in_array($action, ['grade_draft', 'grade_publish'], true)) {
        throw new AccessDenied();
    }
    return academic_transaction(function () use ($user, $classId, $action): string {
        lecturer_class($user, $classId, true);
        $roster = array_column(class_roster($classId), null, 'id');
        $grades = $_POST['grade'] ?? [];
        if (!is_array($grades) || !$grades) {
            throw new FormError('Isi nilai untuk peserta kelas.');
        }
        $published = 0;
        foreach ($grades as $itemId => $grade) {
            if (!isset($roster[$itemId])) {
                throw new AccessDenied();
            }
            if (!is_string($grade) || ($grade !== '' && !isset(GRADE_POINTS[$grade]))) {
                throw new FormError('Pilih nilai huruf yang tersedia.');
            }
            if ($action === 'grade_publish' && $grade !== '') {
                query('UPDATE krs_items SET grade_draft = ?, grade_published = ?, published_at = CURRENT_TIMESTAMP WHERE id = ?',
                    [$grade, $grade, $itemId]);
                $published++;
            } else {
                query('UPDATE krs_items SET grade_draft = ? WHERE id = ?', [$grade ?: null, $itemId]);
            }
        }
        if ($action === 'grade_publish' && $published === 0) {
            throw new FormError('Isi minimal satu nilai sebelum menerbitkan.');
        }
        return $published ? "$published nilai diterbitkan ke KHS." : 'Draf nilai tersimpan.';
    });
}

