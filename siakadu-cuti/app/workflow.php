<?php
declare(strict_types=1);

require_once __DIR__ . '/supabase-storage.php';

function private_dir(): string
{
    global $config;
    $path = realpath($config['private_dir']);
    $public = realpath(__DIR__ . '/../public');
    if ($path === false || $path === $public || ($public && str_starts_with($path, $public . DIRECTORY_SEPARATOR))) {
        throw new RuntimeException('Direktori berkas privat belum siap.');
    }
    return $path;
}

function save_pdf(string $field): array
{
    $file = $_FILES[$field] ?? [];
    $maxSize = uses_supabase_storage() ? 2_000_000 : MAX_PDF_SIZE;
    $limit = uses_supabase_storage() ? '2 MB' : '5 MB';
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new FormError("Unggah semua PDF yang diminta. Batas setiap file $limit.");
    }
    $tmp = $file['tmp_name'];
    $size = filesize($tmp);
    if (!$size || $size > $maxSize || !is_uploaded_file($tmp)) {
        throw new FormError("Setiap PDF harus berukuran 1 byte sampai $limit.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if ($mime !== 'application/pdf' || file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') {
        throw new FormError('Lampiran harus berupa file PDF yang valid.');
    }
    $storageName = bin2hex(random_bytes(24)) . '.pdf';
    if (uses_supabase_storage()) {
        $pdf = file_get_contents($tmp);
        if ($pdf === false) {
            throw new RuntimeException('Gagal membaca PDF unggahan.');
        }

        try {
            supabase_pdf_request('POST', $storageName, $pdf);
        } catch (Throwable $error) {
            cleanup_request_pdf($storageName);
            throw $error;
        }
    } elseif (!move_uploaded_file($tmp, private_dir() . DIRECTORY_SEPARATOR . $storageName)) {
        throw new RuntimeException('Gagal menyimpan PDF.');
    }
    $name = preg_replace('/[^a-zA-Z0-9._ -]/', '_', basename(str_replace(chr(92), '/', $file['name'])));
    $name = substr((string) pathinfo($name, PATHINFO_FILENAME), 0, 100);
    return [$storageName, ($name ?: 'dokumen') . '.pdf', $size];
}

function add_file(int $id, string $kind, array $stored): void
{
    query('INSERT INTO request_files (request_id, kind, storage_name, display_name, size_bytes)
        VALUES (?, ?, ?, ?, ?)', [$id, $kind, ...$stored]);
}

function add_history(int $requestId, int $actorId, string $event, ?string $note = null): void
{
    query('INSERT INTO request_history (request_id, actor_id, event, note) VALUES (?, ?, ?, ?)',
        [$requestId, $actorId, $event, $note]);
}

function request_transaction(callable $work): mixed
{
    $pdo = db();
    $newFiles = [];
    $pdo->beginTransaction();
    try {
        $result = $work($newFiles);
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($newFiles as [$name]) {
            cleanup_request_pdf($name);
        }
        throw $error;
    }
}

function create_request(array $user): int
{
    if ($user['role'] !== 'student') {
        throw new AccessDenied();
    }
    $term = post_text('semester');
    $reason = post_text('reason');
    if ($term === '' || $reason === '' || mb_strlen($reason) > 1500) {
        throw new FormError('Pilih semester dan isi alasan cuti maksimal 1.500 karakter.');
    }
    return request_transaction(function (array &$files) use ($user, $term, $reason): int {
        if (!query('SELECT id FROM academic_terms WHERE label = ? AND allow_leave = TRUE FOR UPDATE', [$term])->fetchColumn()) {
            throw new FormError('Pilih semester yang tersedia untuk pengajuan cuti.');
        }
        $student = query('SELECT * FROM students WHERE user_id = ? FOR UPDATE', [$user['id']])->fetch();
        if (!$student || $student['academic_status'] !== 'active') {
            throw new FormError('Pengajuan cuti tersedia untuk mahasiswa berstatus Aktif.');
        }
        if (query('SELECT id FROM leave_requests WHERE student_id = ? AND semester = ?',
            [$student['id'], $term])->fetch()) {
            throw new FormError('Sudah ada pengajuan untuk semester tersebut.');
        }
        if (query("SELECT id FROM leave_requests WHERE student_id = ?
            AND status IN ('pending_review', 'pending_head', 'approved')", [$student['id']])->fetch()) {
            throw new FormError('Selesaikan pengajuan yang sedang diproses sebelum mengajukan lagi.');
        }
        foreach (['form', 'payment'] as $kind) {
            $files[$kind] = save_pdf($kind);
        }
        query("INSERT INTO leave_requests (student_id, semester, reason, status) VALUES (?, ?, ?, 'pending_review')",
            [$student['id'], $term, $reason]);
        $id = (int) db()->lastInsertId();
        foreach ($files as $kind => $file) {
            add_file($id, $kind, $file);
        }
        add_history($id, (int) $user['id'], 'submitted');
        return $id;
    });
}

function update_request(array $user, int $id, string $action): string
{
    $allowed = [
        'forward' => ['staff', 'pending_review', 'staff_forwarded', 'pending_head'],
        'reject_staff' => ['staff', 'pending_review', 'staff_rejected', 'staff_rejected'],
        'approve' => ['head', 'pending_head', 'head_approved', 'approved'],
        'reject_head' => ['head', 'pending_head', 'head_rejected', 'head_rejected'],
        'archive' => ['head', 'approved', 'decree_archived', null],
        'set_leave' => ['operator', 'approved', 'academic_updated', null],
    ];
    if (!isset($allowed[$action]) || $allowed[$action][0] !== $user['role']) {
        throw new AccessDenied();
    }
    [, $expectedState, $event, $nextState] = $allowed[$action];
    $note = post_text('note');
    if (mb_strlen($note) > 1500 || (str_starts_with($action, 'reject_') && $note === '')) {
        throw new FormError('Isi alasan penolakan dengan maksimal 1.500 karakter.');
    }
    return request_transaction(function (array &$files) use ($user, $id, $action, $note, $expectedState, $event, $nextState): string {
        $request = visible_request($user, $id, true);
        if ($request['status'] !== $expectedState) {
            throw new FormError('Tahap pengajuan sudah berubah. Periksa status terbaru.');
        }
        if ($action === 'forward' && ($request['has_arrears'] || post_text('verified') !== '1')) {
            throw new FormError('Berkas harus lengkap dan status UKT bebas tunggakan sebelum diteruskan.');
        }
        if ($action === 'archive') {
            if ($request['sk_archived_at'] !== null) {
                throw new FormError('SK sudah diarsipkan.');
            }
            $files['decree'] = save_pdf('decree');
            add_file($id, 'decree', $files['decree']);
            query('UPDATE leave_requests SET sk_archived_at = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
        }
        if ($action === 'set_leave') {
            if ($request['academic_updated_at'] !== null || $request['academic_status'] !== 'active') {
                throw new FormError('Status akademik sudah diperbarui atau mahasiswa tidak lagi berstatus Aktif.');
            }
            query("UPDATE students SET academic_status = 'leave' WHERE id = ?", [$request['student_id']]);
            query('UPDATE leave_requests SET academic_updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
        }
        if ($nextState !== null) {
            query('UPDATE leave_requests SET status = ? WHERE id = ?', [$nextState, $id]);
        }
        add_history($id, (int) $user['id'], $event, $note ?: null);
        $completed = query("UPDATE leave_requests SET status = 'completed' WHERE id = ? AND status = 'approved'
            AND sk_archived_at IS NOT NULL AND academic_updated_at IS NOT NULL", [$id])->rowCount();
        if ($completed) {
            add_history($id, (int) $user['id'], 'completed');
            return 'Pengajuan selesai. Mahasiswa sekarang bisa mengunduh SK.';
        }
        return EVENTS[$event] . '.';
    });
}

function download_request_file(array $user, int $requestId, int $fileId): never
{
    $request = visible_request($user, $requestId);
    $file = query('SELECT * FROM request_files WHERE id = ? AND request_id = ?', [$fileId, $requestId])->fetch();
    if (!$file || ($file['kind'] === 'decree' && $user['role'] === 'student' && $request['status'] !== 'completed')) {
        throw new AccessDenied();
    }
    if (uses_supabase_storage()) {
        $pdf = supabase_pdf_request('GET', $file['storage_name']);
        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: attachment; filename="' . $file['display_name'] . '"');
        echo $pdf;
        exit;
    }

    $path = private_dir() . DIRECTORY_SEPARATOR . basename($file['storage_name']);
    if (!is_readable($path)) {
        throw new AccessDenied();
    }
    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: attachment; filename="' . $file['display_name'] . '"');
    readfile($path);
    exit;
}

