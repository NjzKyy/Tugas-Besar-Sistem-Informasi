<?php
declare(strict_types=1);

function academic_action(array $user, string $page, string $action): never
{
    require_role($user, ACADEMIC_ROUTES[$page][0]);
    $termId = positive_number($_GET['term'] ?? null);
    $classId = positive_number($_GET['class'] ?? null);
    $planId = positive_number($_GET['plan'] ?? null);
    $params = array_filter(['term' => $termId, 'class' => $classId, 'plan' => $planId]);
    try {
        $message = match ($page) {
            'krs' => save_krs($user, $termId ?? throw new AccessDenied(), $action),
            'grades' => save_grades($user, $classId ?? throw new AccessDenied(), $action),
            'advising' => save_advice($user, $termId ?? throw new AccessDenied(), $planId ?? throw new AccessDenied(), $action),
            'academic' => save_catalog($user, $action === 'save_' . catalog_tab() ? $action : '',
                $termId ?? 0, catalog_edit_id()),
            default => throw new AccessDenied(),
        };
        flash('success', $message);
    } catch (FormError $error) {
        flash('error', $error->getMessage());
        if ($page === 'academic' && catalog_edit_id() !== null) {
            $params['edit'] = catalog_edit_id();
        }
    }
    if ($page === 'academic') {
        $params['tab'] = catalog_tab();
    }
    redirect($page, $params);
}

function academic_view(array $user, string $page): array
{
    require_role($user, ACADEMIC_ROUTES[$page][0]);
    $student = $user['role'] === 'student' ? student_record((int) $user['id']) : null;
    $profile = $student ? student_profile((int) $student['id']) : null;
    if ($page === 'curriculum') {
        return curriculum_view($profile);
    }
    if ($page === 'transcript') {
        return transcript_data((int) $student['id']) + compact('student', 'profile');
    }

    $terms = term_list();
    $term = selected_term($terms, $profile ? (int) $profile['current_term_id'] : null);
    $termId = $term ? (int) $term['id'] : null;
    $context = compact('terms', 'term', 'termId');
    if ($page === 'academic') {
        $tab = catalog_tab();
        $id = catalog_edit_id();
        $courses = query('SELECT * FROM academic_courses ORDER BY code')->fetchAll();
        $lecturers = query("SELECT id, name FROM users WHERE role = 'lecturer' ORDER BY name")->fetchAll();
        $curricula = query('SELECT * FROM academic_curricula ORDER BY code')->fetchAll();
        $students = $tab === 'advisors' ? query('SELECT s.id, s.npm, u.name FROM students s
            JOIN users u ON u.id = s.user_id ORDER BY u.name')->fetchAll() : [];
        $rows = match ($tab) {
            'terms' => $terms,
            'courses' => $courses,
            'classes' => $termId ? classes_for_term($termId) : [],
            'curricula' => $curricula,
            'advisors' => $termId ? query('SELECT s.id, u.name AS student, pa.name AS advisor, p.entry_year, c.title, t.label AS current_term
                FROM academic_advisors a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id
                JOIN users pa ON pa.id = a.lecturer_id LEFT JOIN student_academic_profiles p ON p.student_id = s.id
                LEFT JOIN academic_curricula c ON c.id = p.curriculum_id LEFT JOIN academic_terms t ON t.id = p.current_term_id
                WHERE a.term_id = ? ORDER BY u.name', [$termId])->fetchAll() : [],
        };
        $edit = array_column($rows, null, 'id')[$id] ?? null;
        if ($id !== null && (!$edit || $tab === 'advisors')) {
            throw new AccessDenied();
        }
        return $context + compact('tab', 'rows', 'edit', 'courses', 'lecturers', 'curricula', 'students');
    }
    if ($page === 'advising') {
        $queue = $termId ? query("SELECT p.*, u.name AS student_name, s.npm FROM krs_plans p
            JOIN academic_advisors a ON a.term_id = p.term_id AND a.student_id = p.student_id
            JOIN students s ON s.id = p.student_id JOIN users u ON u.id = s.user_id
            WHERE a.lecturer_id = ? AND p.term_id = ? AND p.review_status <> 'draft'
            ORDER BY (p.review_status = 'submitted') DESC, u.name", [$user['id'], $termId])->fetchAll() : [];
        $plan = null;
        if (array_key_exists('plan', $_GET)) {
            $plan = advise_plan($user, $termId ?? throw new AccessDenied(),
                positive_number($_GET['plan']) ?? throw new AccessDenied());
        }
        $items = $plan ? plan_items((int) $plan['id']) : [];
        $history = $plan ? krs_history((int) $plan['id']) : [];
        $leave = $plan && student_on_leave((int) $plan['student_id'], $term['label']);
        $canDecide = $plan && $plan['review_status'] === 'submitted' && !$leave && krs_is_open($term);
        return $context + compact('queue', 'plan', 'items', 'history', 'leave', 'canDecide');
    }
    if ($page === 'grades') {
        $classes = $termId ? query(CLASS_SELECT . ' WHERE c.term_id = ? AND c.lecturer_id = ? ORDER BY x.code, c.section',
            [$termId, $user['id']])->fetchAll() : [];
        $class = null;
        if (array_key_exists('class', $_GET)) {
            $class = lecturer_class($user, positive_number($_GET['class']) ?? throw new AccessDenied());
            if ((int) $class['term_id'] !== $termId) {
                throw new AccessDenied();
            }
        }
        $roster = $class ? class_roster((int) $class['id']) : [];
        return $context + compact('classes', 'class', 'roster');
    }

    $plan = $termId ? query('SELECT * FROM krs_plans WHERE term_id = ? AND student_id = ?', [$termId, $student['id']])->fetch() : null;
    $final = $plan && $plan['finalized_at'] !== null;
    if ($page === 'krsprint' && !$final) {
        throw new AccessDenied();
    }
    $items = $plan && ($page === 'krs' || $final) ? plan_items((int) $plan['id']) : [];
    $leave = $term && student_on_leave((int) $student['id'], $term['label']);
    $open = $term && krs_is_open($term);
    $isProfileTerm = !$profile || (int) $profile['current_term_id'] === $termId;
    $review = $plan['review_status'] ?? 'draft';
    $editable = $term && $open && !$leave && $isProfileTerm && in_array($review, ['draft','revision'], true);
    $classes = $page === 'krs' && $termId && $editable ? student_catalog((int) $student['id'], $termId) : [];
    $history = $page === 'krs' && $plan ? krs_history((int) $plan['id']) : [];
    $advisor = $termId && in_array($page, ['krs','krsprint'], true) ? advisor_for((int) $student['id'], $termId) : null;
    $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
    if ($search !== '') {
        $classes = array_filter($classes, static fn(array $c): bool => mb_stripos(
            $c['course_name'] . ' ' . $c['code'] . ' ' . $c['lecturer_name'], $search
        ) !== false);
    }
    return $context + compact('student', 'profile', 'items', 'final', 'leave', 'open', 'classes', 'search',
        'review', 'editable', 'isProfileTerm', 'history', 'advisor', 'plan');
}

