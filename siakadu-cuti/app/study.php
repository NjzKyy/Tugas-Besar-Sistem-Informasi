<?php
declare(strict_types=1);

const COURSE_CATEGORIES = [
    'core' => 'Wajib', 'lab' => 'Praktikum', 'concentration' => 'Wajib konsentrasi',
    'elective' => 'Pilihan bebas', 'field' => 'Kegiatan lapangan', 'final' => 'Tugas akhir',
];
const KRS_STATUSES = [
    'draft' => 'Draf', 'submitted' => 'Diajukan', 'revision' => 'Perlu revisi', 'approved' => 'Disetujui',
];
const KRS_EVENTS = ['submitted' => 'KRS diajukan', 'revision' => 'PA meminta revisi', 'approved' => 'KRS disetujui PA'];

function default_landing(array $user): string
{
    if ($user['role'] !== 'lecturer') {
        return 'dashboard';
    }
    return query('SELECT 1 FROM academic_advisors WHERE lecturer_id = ? LIMIT 1', [$user['id']])->fetchColumn()
        ? 'advising' : 'grades';
}

function academic_term_index(string $label): ?int
{
    if (!preg_match('/^([0-9]{4})\/[0-9]{4} (Ganjil|Genap)$/D', $label, $parts)) {
        return null;
    }
    return 2 * (int) $parts[1] + ($parts[2] === 'Genap' ? 1 : 0);
}

function student_profile(int $studentId): ?array
{
    return query('SELECT p.*, c.title AS curriculum_title, c.source_url, c.target_credits, t.label AS current_term
        FROM student_academic_profiles p JOIN academic_curricula c ON c.id = p.curriculum_id
        JOIN academic_terms t ON t.id = p.current_term_id WHERE p.student_id = ?', [$studentId])->fetch() ?: null;
}

function study_semester(array $profile): ?int
{
    $index = academic_term_index($profile['current_term']);
    return $index === null ? null : $index - 2 * (int) $profile['entry_year'] + 1;
}

function curriculum_view(?array $profile): array
{
    $group = positive_number($_GET['semester'] ?? null, 8);
    $category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
    $track = is_string($_GET['track'] ?? null) ? $_GET['track'] : '';
    $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
    $catalog = $profile ? query('SELECT p.*, a.name, a.credits FROM curriculum_courses p
        JOIN academic_courses a ON a.id = p.course_id WHERE p.curriculum_id = ?
        ORDER BY p.semester_number, p.id', [$profile['curriculum_id']])->fetchAll() : [];
    $tracks = array_values(array_unique(array_filter(array_column($catalog, 'track'))));
    $matches = array_filter($catalog, static function (array $row) use ($group, $category, $track, $search): bool {
        $label = $row['name'] . ' ' . ($row['official_code'] ?? '');
        return (!$group || $group === (int) $row['semester_number'])
            && ($category === '' || $category === $row['category'])
            && ($track === '' || $track === $row['track'])
            && ($search === '' || mb_stripos($label, $search) !== false);
    });
    $groups = [];
    foreach ($matches as $row) {
        $groups[$row['semester_number']][] = $row;
    }
    return compact('groups', 'group', 'tracks', 'track', 'category', 'search', 'profile');
}

function advisor_for(int $studentId, int $termId): ?array
{
    return query('SELECT u.id, u.name FROM academic_advisors a JOIN users u ON u.id = a.lecturer_id
        WHERE a.student_id = ? AND a.term_id = ?', [$studentId, $termId])->fetch() ?: null;
}

function krs_history(int $planId): array
{
    return query('SELECT d.*, u.name AS actor FROM krs_decisions d JOIN users u ON u.id = d.actor_id
        WHERE d.plan_id = ? ORDER BY d.id DESC', [$planId])->fetchAll();
}

function krs_event(int $planId, int $actorId, string $event, ?string $note = null): void
{
    query('INSERT INTO krs_decisions (plan_id, actor_id, event, note) VALUES (?, ?, ?, ?)', [$planId, $actorId, $event, $note]);
}

function validate_course_requirements(int $studentId, array $term, array $classes): void
{
    $requirements = query('SELECT r.course_id, r.prior_course_id, c.name AS prior_name
        FROM student_academic_profiles s JOIN curriculum_requirements r ON r.curriculum_id = s.curriculum_id
        JOIN academic_courses c ON c.id = r.prior_course_id WHERE s.student_id = ?', [$studentId])->fetchAll();
    $chosen = array_column($classes, null, 'course_id');
    $requirements = array_filter($requirements, static fn(array $r): bool => isset($chosen[$r['course_id']]));
    if (!$requirements) {
        return;
    }
    $completed = query('SELECT c.course_id, t.label FROM krs_plans p JOIN krs_items i ON i.plan_id = p.id
        JOIN academic_classes c ON c.id = i.class_id JOIN academic_terms t ON t.id = p.term_id
        WHERE p.student_id = ? AND p.finalized_at IS NOT NULL AND i.grade_published IS NOT NULL', [$studentId])->fetchAll();
    $eligible = [];
    $target = academic_term_index($term['label']);
    foreach ($completed as $row) {
        $time = academic_term_index($row['label']);
        if ($target !== null && $time !== null && $time < $target) {
            $eligible[$row['course_id']] = true;
        }
    }
    foreach ($requirements as $rule) {
        if (!isset($eligible[$rule['prior_course_id']])) {
            throw new FormError('Selesaikan teori ' . $rule['prior_name'] . ' pada semester sebelumnya sebelum mengambil praktikumnya.');
        }
    }
}

function student_catalog(int $studentId, int $termId): array
{
    $profile = student_profile($studentId);
    if (!$profile) {
        return array_values(array_filter(classes_for_term($termId), static fn(array $class): bool => $class['section'] !== 'ARSIP'));
    }
    return query(CLASS_SELECT . ' WHERE c.term_id = ? AND c.section <> ? AND EXISTS (
        SELECT 1 FROM curriculum_courses cc WHERE cc.curriculum_id = ? AND cc.course_id = c.course_id
        ) ORDER BY c.weekday, c.starts_at, x.code, c.section', [$termId, 'ARSIP', $profile['curriculum_id']])->fetchAll();
}

function advise_plan(array $user, int $termId, int $planId): array
{
    require_role($user, 'lecturer');
    $plan = query("SELECT p.*, s.npm, u.name AS student_name, t.label AS term_label
        FROM krs_plans p JOIN academic_advisors a ON a.student_id = p.student_id AND a.term_id = p.term_id
        JOIN students s ON s.id = p.student_id JOIN users u ON u.id = s.user_id
        JOIN academic_terms t ON t.id = p.term_id
        WHERE p.id = ? AND p.term_id = ? AND a.lecturer_id = ? AND p.review_status <> 'draft'",
        [$planId, $termId, $user['id']])->fetch();
    if (!$plan) {
        throw new AccessDenied();
    }
    return $plan;
}

function save_advice(array $user, int $termId, int $planId, string $action): string
{
    require_role($user, 'lecturer');
    if (!in_array($action, ['pa_approve', 'pa_revision'], true)) {
        throw new AccessDenied();
    }
    $note = post_text('note');
    if (mb_strlen($note) > 1500 || ($action === 'pa_revision' && $note === '')) {
        throw new FormError('Isi catatan revisi dengan maksimal 1.500 karakter.');
    }
    return academic_transaction(function () use ($user, $termId, $planId, $action, $note): string {
        $term = lock_term($termId);
        // Lock the plan owner before reading snapshots, so cuti and PA decisions see each other.
        $owner = query('SELECT student_id FROM krs_plans WHERE id = ? AND term_id = ? FOR UPDATE', [$planId, $termId])->fetchColumn();
        if (!$owner || !query('SELECT id FROM students WHERE id = ? FOR UPDATE', [$owner])->fetchColumn()) {
            throw new AccessDenied();
        }
        $plan = advise_plan($user, $termId, $planId);
        if (student_on_leave((int) $owner, $term['label'])) {
            throw new FormError('KRS semester ini hanya bisa dibaca karena mahasiswa berstatus Cuti.');
        }
        if ($plan['review_status'] !== 'submitted') {
            throw new FormError('Keputusan hanya bisa diberikan pada KRS berstatus Diajukan.');
        }
        if (!krs_is_open($term)) {
            throw new FormError('Periode KRS semester ini tidak dibuka.');
        }
        if ($action === 'pa_revision') {
            query("UPDATE krs_plans SET review_status = 'revision' WHERE id = ?", [$planId]);
            krs_event($planId, (int) $user['id'], 'revision', $note);
            return 'Permintaan revisi dikirim ke mahasiswa.';
        }
        $items = plan_items($planId);
        validate_krs($items, array_column(classes_for_term($termId), null, 'id'), $term);
        validate_course_requirements((int) $owner, $term, $items);
        query("UPDATE krs_plans SET review_status = 'approved', finalized_at = CURRENT_TIMESTAMP WHERE id = ?", [$planId]);
        krs_event($planId, (int) $user['id'], 'approved', $note === '' ? null : $note);
        return 'KRS disetujui. Jadwal dan cetak KRS tersedia untuk mahasiswa.';
    });
}

function transcript_data(int $studentId): array
{
    $rows = query('SELECT i.id, i.grade_published, c.course_id, x.code, x.name AS course_name, x.credits,
        t.label AS term_label, p.term_id FROM krs_plans p JOIN krs_items i ON i.plan_id = p.id
        JOIN academic_classes c ON c.id = i.class_id JOIN academic_courses x ON x.id = c.course_id
        JOIN academic_terms t ON t.id = p.term_id WHERE p.student_id = ?
        AND p.finalized_at IS NOT NULL AND i.grade_published IS NOT NULL', [$studentId])->fetchAll();
    usort($rows, static function (array $left, array $right): int {
        return (academic_term_index($right['term_label']) ?? 0) <=> (academic_term_index($left['term_label']) ?? 0)
            ?: strcmp($right['term_label'], $left['term_label'])
            ?: (int) $right['id'] <=> (int) $left['id'];
    });
    $seen = [];
    $credits = 0;
    $weighted = 0;
    foreach ($rows as &$row) {
        $id = (int) $row['course_id'];
        $row['counted'] = !isset($seen[$id]);
        if ($row['counted']) {
            $seen[$id] = true;
            $credits += (int) $row['credits'];
            $weighted += GRADE_POINTS[$row['grade_published']] * (int) $row['credits'];
        }
    }
    unset($row);
    $gpa = $credits ? number_format($weighted / $credits, 2, ',', '.') : null;
    return compact('rows', 'credits', 'gpa');
}

