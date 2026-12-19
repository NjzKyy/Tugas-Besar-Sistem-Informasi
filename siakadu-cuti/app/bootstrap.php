<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.example.php';
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace($config, require __DIR__ . '/config.local.php');
}
foreach (['host', 'port', 'name', 'user', 'password'] as $key) {
    $value = getenv('SIAKADU_DB_' . strtoupper($key));
    if ($value !== false) {
        $config['db_' . $key] = $value;
    }
}
date_default_timezone_set($config['timezone']);

function db(): PDO
{
    global $config;
    static $pdo;
    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (getenv('SIAKADU_DB_TLS') === '1') {
            $options[PHP_VERSION_ID >= 80400 ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA] = __DIR__ . '/tidb-ca.pem';
            $options[PHP_VERSION_ID >= 80400 ? \Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }

        $pdo = new PDO(
            'mysql:host=' . $config['db_host'] . ';port=' . $config['db_port']
                . ';dbname=' . $config['db_name'] . ';charset=utf8mb4',
            $config['db_user'],
            $config['db_password'],
            $options
        );
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function h(string|int|null $input): string
{
    return htmlspecialchars((string) $input, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $page = 'dashboard', array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $page, array $params = []): never
{
    header('Location: ' . app_url($page, $params), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [$type, $message];
}

function form_token(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function post_text(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function app_date(string $date): string
{
    $time = new DateTimeImmutable($date);
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $time->format('d') . ' ' . $months[(int) $time->format('n') - 1] . ' ' . $time->format('Y');
}

const ROLES = [
    'student' => 'Mahasiswa',
    'staff' => 'Staf Akademik',
    'head' => 'Kaprodi',
    'operator' => 'Operator SIAKAD',
    'lecturer' => 'Dosen',
];

const STATES = [
    'pending_review' => ['Menunggu verifikasi', 'waiting'],
    'pending_head' => ['Menunggu Kaprodi', 'waiting'],
    'approved' => ['Disetujui', 'approved'],
    'staff_rejected' => ['Ditolak staf', 'rejected'],
    'head_rejected' => ['Ditolak Kaprodi', 'rejected'],
    'completed' => ['Selesai', 'completed'],
];

const EVENTS = [
    'submitted' => 'Pengajuan dikirim',
    'staff_forwarded' => 'Berkas diteruskan ke Kaprodi',
    'staff_rejected' => 'Pengajuan ditolak staf',
    'head_approved' => 'Pengajuan disetujui Kaprodi',
    'head_rejected' => 'Pengajuan ditolak Kaprodi',
    'decree_archived' => 'SK cuti diarsipkan',
    'academic_updated' => 'Status akademik diubah menjadi Cuti',
    'completed' => 'Pengajuan selesai dan SK tersedia',
];

const FILE_KINDS = ['form' => 'Formulir cuti', 'payment' => 'Bukti bayar UKT', 'decree' => 'SK cuti akademik'];
const MAX_PDF_SIZE = 5 * 1024 * 1024;

final class FormError extends RuntimeException {}
final class AccessDenied extends RuntimeException {}

function request_id(): int
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        throw new AccessDenied();
    }
    return $id;
}

function request_scope(array $user): array
{
    return match ($user['role']) {
        'student' => ['s.user_id = ?', [$user['id']]],
        'staff' => ['1 = 1', []],
        'head' => ["r.status IN ('pending_head','head_rejected','approved','completed')", []],
        'operator' => ["r.status IN ('approved','completed')", []],
        default => throw new AccessDenied(),
    };
}

const REQUEST_SELECT = 'SELECT r.*, s.npm, s.user_id AS student_user_id, s.academic_status,
    s.has_arrears, u.name AS student_name
    FROM leave_requests r INNER JOIN students s ON s.id = r.student_id
    INNER JOIN users u ON u.id = s.user_id';

function visible_request(array $user, int $id, bool $lock = false): array
{
    [$scope, $params] = request_scope($user);
    $row = query(REQUEST_SELECT . " WHERE r.id = ? AND ($scope)" . ($lock ? ' FOR UPDATE' : ''),
        [$id, ...$params])->fetch();
    if (!$row) {
        throw new AccessDenied();
    }
    return $row;
}

function student_record(int $userId): array
{
    $student = query('SELECT * FROM students WHERE user_id = ?', [$userId])->fetch();
    if (!$student) {
        throw new AccessDenied();
    }
    return $student;
}

function status_badge(string $status): string
{
    [$label, $color] = STATES[$status];
    return '<span class="badge ' . h($color) . '"><span aria-hidden="true"></span>' . h($label) . '</span>';
}

function academic_label(string $status): string
{
    return $status === 'leave' ? 'Cuti' : 'Aktif';
}

function initials(string $name): string
{
    $words = explode(' ', trim($name));
    return strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
}

