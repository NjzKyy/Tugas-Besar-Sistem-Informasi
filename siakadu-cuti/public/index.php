<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/workflow.php';
require __DIR__ . '/../app/academic.php';
require __DIR__ . '/../app/study.php';
require __DIR__ . '/../app/catalog.php';
require __DIR__ . '/../app/academic_pages.php';

ini_set('session.use_strict_mode', '1');
session_name('siakadu_demo');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
if (getenv('SIAKADU_SESSION_DRIVER') === 'database') {
    require_once __DIR__ . '/../app/database-session.php';
    ini_set('session.cookie_secure', '1');
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    session_set_save_handler(new DatabaseSessionHandler(db(), 3600), true);
}
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Cache-Control: no-store');

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'dashboard';
$user = $_SESSION['user'] ?? null;
$action = post_text('action');
$errorMessage = null;
$loginName = $oldTerm = $oldReason = '';
$title = 'Dasbor';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], post_text('csrf'))) {
            if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                throw new FormError('Total ukuran unggahan melebihi batas server. Pilih PDF yang lebih kecil.');
            }
            throw new AccessDenied();
        }
        if ($action === 'login') {
            $loginName = post_text('username');
            $account = query('SELECT * FROM users WHERE username = ?', [$loginName])->fetch();
            if (!$account || !password_verify(post_text('password'), $account['password_hash'])) {
                throw new FormError('Nama pengguna atau kata sandi kurang tepat.');
            }
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['user'] = array_intersect_key($account, array_flip(['id', 'name', 'role', 'username']));
            redirect(default_landing($account));
        }
        if (!$user) {
            throw new AccessDenied();
        }
        if ($action === 'logout') {
            $_SESSION = [];
            $cookie = session_get_cookie_params();
            unset($cookie['lifetime']);
            setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
            session_destroy();
            redirect('login');
        }
        if ($action === 'create') {
            $oldTerm = post_text('semester');
            $oldReason = post_text('reason');
            $id = create_request($user);
            flash('success', 'Pengajuan berhasil dikirim ke staf akademik.');
            redirect('detail', ['id' => $id]);
        }
        if (isset(ACADEMIC_ROUTES[$page])) {
            academic_action($user, $page, $action);
        }
        $id = request_id();
        flash('success', update_request($user, $id, $action));
        redirect('detail', ['id' => $id]);
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET, POST');
        exit;
    }
} catch (FormError $error) {
    if ($user && $page === 'detail') {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id) {
            flash('error', $error->getMessage());
            redirect('detail', ['id' => $id]);
        }
    }
    $errorMessage = $error->getMessage();
    http_response_code(422);
} catch (AccessDenied) {
    http_response_code(403);
    $page = 'forbidden';
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $page = 'unavailable';
}

try {
    if (!$user && !in_array($page, ['login', 'forbidden', 'unavailable'], true)) {
        redirect('login');
    }
    if ($user && $page === 'login') {
        redirect(default_landing($user));
    }
    if ($user && $page === 'dashboard' && $user['role'] === 'lecturer') {
        redirect(default_landing($user));
    }
    switch ($page) {
        case 'krs':
        case 'schedule':
        case 'khs':
        case 'curriculum':
        case 'transcript':
        case 'krsprint':
        case 'academic':
        case 'grades':
        case 'advising':
            $academicContext = academic_view($user, $page);
            $title = ACADEMIC_ROUTES[$page][1];
            break;
        case 'dashboard':
            [$scope, $params] = request_scope($user);
            $items = query(REQUEST_SELECT . " WHERE $scope ORDER BY r.created_at DESC, r.id DESC", $params)->fetchAll();
            $filter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
            $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
            if (!isset(STATES[$filter])) {
                $filter = '';
            }
            $visible = array_values(array_filter($items, static function (array $item) use ($filter, $search): bool {
                $haystack = $item['student_name'] . ' ' . $item['npm'] . ' ' . $item['semester'] . ' ' . request_code($item['id']);
                return ($filter === '' || $item['status'] === $filter)
                    && ($search === '' || mb_stripos($haystack, $search) !== false);
            }));
            $student = $user['role'] === 'student' ? student_record((int) $user['id']) : null;
            $profile = $student ? student_profile((int) $student['id']) : null;
            $title = $student ? 'Dasbor Mahasiswa' : 'Dasbor ' . ROLES[$user['role']];
            break;
        case 'new':
            if ($user['role'] !== 'student') {
                throw new AccessDenied();
            }
            $student = student_record((int) $user['id']);
            $leaveTerms = leave_terms();
            $title = 'Ajukan Cuti';
            break;
        case 'detail':
            $request = visible_request($user, request_id());
            $requestId = (int) $request['id'];
            $files = query('SELECT * FROM request_files WHERE request_id = ? ORDER BY id', [$requestId])->fetchAll();
            if ($user['role'] === 'student' && $request['status'] !== 'completed') {
                $files = array_filter($files, static fn(array $f): bool => $f['kind'] !== 'decree');
            }
            $history = query('SELECT h.*, u.name AS actor, u.role AS actor_role FROM request_history h
                INNER JOIN users u ON u.id = h.actor_id WHERE h.request_id = ? ORDER BY h.id DESC', [$requestId])->fetchAll();
            $title = 'Detail Pengajuan';
            break;
        case 'file':
            $file = filter_input(INPUT_GET, 'file', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$file) {
                throw new AccessDenied();
            }
            download_request_file($user, request_id(), $file);
        case 'login':
        case 'forbidden':
        case 'unavailable':
            break;
        default:
            http_response_code(404);
            $page = 'missing';
    }
} catch (AccessDenied) {
    http_response_code(403);
    $page = 'forbidden';
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $page = 'unavailable';
}

function request_code(int $id): string
{
    return 'CT-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
require __DIR__ . '/../app/view.php';

