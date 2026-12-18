<?php
function icon(string $type): string
{
    $symbols = [
        'dashboard' => '▦', 'plus' => '+', 'folder' => '▱', 'time' => '◷',
        'check' => '✓', 'arrow' => '→', 'download' => '↓', 'search' => '⌕',
        'menu' => '☰', 'logout' => '↪', 'file' => '▤', 'back' => '←',
    ];
    return '<span class="icon icon-' . h($type) . '" aria-hidden="true">' . h($symbols[$type]) . '</span>';
}
function brand(): void
{
    ?>
    <div class="brand">
        <span class="brand-logo"><img src="assets/logo-unila.png" width="40" height="40" alt="Universitas Lampung"></span>
        <span><strong>SIAKADU</strong><small>Universitas Lampung</small></span>
    </div>
    <?php
}
function upload_field(string $name, string $label): void
{
    ?>
    <label class="upload-box">
        <span class="upload-icon"><?= icon('file') ?></span>
        <span class="upload-copy"><strong><?= h($label) ?></strong><small>PDF · Maksimal 5 MB</small>
            <span class="file-name" data-file-name aria-live="polite">Belum ada file</span></span>
        <input type="file" name="<?= h($name) ?>" accept="application/pdf,.pdf" required>
    </label>
    <?php
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10263f">
    <title><?= h($page === 'login' ? 'Masuk' : $title) ?> — SIAKADU Demo</title>
    <link rel="icon" type="image/png" href="assets/logo-unila.png">
    <link rel="stylesheet" href="assets/app.css">
    <link rel="stylesheet" href="assets/academic.css">
    <script src="assets/app.js" defer></script>
</head>
<body class="<?= $page === 'login' ? 'login-page' : 'app-page' ?>">
<?php if ($page === 'login'): ?>
    <?php require __DIR__ . '/views/login.php'; ?>
<?php elseif ($user): ?>
    <a class="skip-link" href="#main">Langsung ke konten</a>
    <div class="app-shell">
        <aside id="navigation" class="sidebar" aria-label="Navigasi aplikasi">
            <?php brand(); ?>
            <nav>
                <div class="nav-caption">Menu utama</div>
                <?php if ($user['role'] !== 'lecturer'): ?>
                    <a href="<?= h(app_url()) ?>" <?= $page === 'dashboard' || $page === 'detail' ? 'aria-current="page"' : '' ?>><?= icon('dashboard') ?> <?= $user['role'] === 'student' ? 'Dasbor dan Cuti' : 'Antrean Cuti' ?></a>
                <?php endif; ?>
                <?php if ($user['role'] === 'student'): ?>
                    <a href="<?= h(app_url('new')) ?>" <?= $page === 'new' ? 'aria-current="page"' : '' ?>><?= icon('plus') ?> Ajukan cuti</a>
                <?php endif; ?>
                <?php foreach (['curriculum' => ['Kurikulum Prodi', 'folder'], 'krs' => ['KRS', 'file'],
                    'schedule' => ['Jadwal Kuliah', 'dashboard'], 'khs' => ['Nilai dan KHS', 'check'],
                    'transcript' => ['IPK dan Transkrip', 'file'], 'academic' => ['Kelola Akademik', 'folder'],
                    'advising' => ['Persetujuan KRS', 'check'], 'grades' => ['Nilai Kelas', 'check']] as $route => [$label, $symbol]): ?>
                    <?php if ($user['role'] === ACADEMIC_ROUTES[$route][0]): ?>
                        <a href="<?= h(app_url($route)) ?>" <?= $page === $route ? 'aria-current="page"' : '' ?>><?= icon($symbol) ?> <?= h($label) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-profile"><span class="avatar"><?= h(initials($user['name'])) ?></span><span><strong><?= h($user['name']) ?></strong><small><?= h(ROLES[$user['role']]) ?></small></span></div>
                <form method="post" action="<?= h(app_url()) ?>">
                    <?= form_token() ?><input name="action" type="hidden" value="logout">
                    <button type="submit"><?= icon('logout') ?> Keluar</button>
                </form>
            </div>
        </aside>
        <div class="app-body">
            <header class="topbar">
                <div class="topbar-title">
                    <button type="button" class="icon-button mobile-menu" data-menu aria-controls="navigation" aria-expanded="false" aria-label="Buka menu"><?= icon('menu') ?></button>
                    <img class="topbar-logo" src="assets/logo-unila.png" width="30" height="30" alt="Universitas Lampung">
                    <span>Layanan akademik <span class="crumb-divider">/</span> <strong><?= h($title) ?></strong></span>
                </div>
                <span class="topbar-demo"><span class="dot"></span> Mode demo</span>
            </header>
            <main class="main-content" id="main">
                <?php require __DIR__ . '/views/notice.php'; ?>
                <?php
                $view = isset(ACADEMIC_ROUTES[$page]) ? 'academic'
                    : match ($page) { 'dashboard', 'new', 'detail' => $page, default => 'error' };
                require __DIR__ . '/views/' . $view . '.php';
                ?>
                <footer class="app-footer">Prototipe tugas kelompok <span>·</span> Sistem Informasi Akademik</footer>
            </main>
        </div>
    </div>
<?php else: ?>
    <main class="standalone-error"><?php brand(); require __DIR__ . '/views/error.php'; ?></main>
<?php endif; ?>
<dialog id="confirm-action" aria-labelledby="confirm-title">
    <form method="dialog">
        <h2 id="confirm-title">Konfirmasi tindakan</h2>
        <p id="confirm-copy"></p>
        <div class="actions"><button class="button secondary" value="cancel" autofocus>Batal</button><button class="button primary" value="confirm">Lanjutkan</button></div>
    </form>
</dialog>
</body>
</html>

