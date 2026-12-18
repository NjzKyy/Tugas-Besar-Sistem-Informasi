<?php
$isStudent = $user['role'] === 'student';
$needsAction = array_filter($items, static fn(array $r): bool => match ($user['role']) {
    'student' => in_array($r['status'], ['pending_review', 'pending_head', 'approved'], true),
    'staff' => $r['status'] === 'pending_review',
    'head' => $r['status'] === 'pending_head' || ($r['status'] === 'approved' && !$r['sk_archived_at']),
    'operator' => $r['status'] === 'approved' && !$r['academic_updated_at'],
});
$done = array_filter($items, static fn(array $r): bool => $r['status'] === 'completed');
$firstName = explode(' ', $user['name'])[0];
$subtitle = match ($user['role']) {
    'student' => $profile ? 'S1 Teknik Informatika · Angkatan ' . $profile['entry_year'] . ' · Semester ' . study_semester($profile)
        : 'Akses rencana studi, jadwal kuliah, nilai, dan pengajuan cuti akademik.',
    'staff' => 'Periksa kelengkapan dokumen dan status UKT sebelum pengajuan diteruskan.',
    'head' => 'Tinjau pengajuan mahasiswa dan arsipkan surat keputusan cuti.',
    'operator' => 'Perbarui status akademik untuk pengajuan yang telah disetujui.',
};
?>
<section class="dashboard-hero" aria-labelledby="dashboard-heading">
    <div>
        <div class="eyebrow light"><span class="dot"></span> <?= h(ROLES[$user['role']]) ?></div>
        <h1 id="dashboard-heading"><?= h($isStudent ? "Halo, $firstName" : 'Antrean Pengajuan Cuti') ?></h1>
        <p><?= h($subtitle) ?></p>
        <?php if ($isStudent && $student['academic_status'] === 'active'): ?>
            <a class="button hero-button" href="<?= h(app_url('new')) ?>"><?= icon('plus') ?> Ajukan Cuti</a>
        <?php endif; ?>
    </div>
    <div class="hero-motif" aria-hidden="true"><span></span><span></span><span></span><b><?= icon('file') ?></b></div>
</section>
<?php if ($isStudent): ?>
    <nav class="module-shortcuts" aria-label="Layanan akademik">
        <?php foreach (['krs' => ['Kartu Rencana Studi', 'file'], 'schedule' => ['Jadwal Kuliah', 'dashboard'],
            'khs' => ['Nilai dan KHS', 'check'], 'curriculum' => ['Kurikulum Prodi', 'folder'],
            'transcript' => ['IPK dan Transkrip', 'file']] as $route => [$label, $symbol]): ?>
            <a class="card module-shortcut" href="<?= h(app_url($route)) ?>"><span class="stat-icon blue"><?= icon($symbol) ?></span><?= h($label) ?><?= icon('arrow') ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
<div class="stats-grid">
    <div class="stat card"><span class="stat-icon blue"><?= icon($isStudent ? 'check' : 'folder') ?></span><div><small><?= $isStudent ? 'Status akademik' : 'Total pengajuan' ?></small><strong><?= $isStudent ? h(academic_label($student['academic_status'])) : count($items) ?></strong></div></div>
    <div class="stat card"><span class="stat-icon amber"><?= icon('time') ?></span><div><small><?= $isStudent ? 'Dalam proses' : 'Perlu ditangani' ?></small><strong><?= count($needsAction) ?></strong></div></div>
    <div class="stat card"><span class="stat-icon green"><?= icon('check') ?></span><div><small>Pengajuan selesai</small><strong><?= count($done) ?></strong></div></div>
</div>
<section class="card table-card" aria-labelledby="request-heading">
    <div class="section-heading">
        <div><h2 id="request-heading"><?= $isStudent ? 'Pengajuan Cuti Saya' : 'Daftar Pengajuan' ?></h2><p><?= $isStudent ? 'Lihat status, riwayat, dan dokumen pengajuan cuti.' : 'Pilih pengajuan untuk melihat detail dan tindakan yang tersedia.' ?></p></div>
        <span class="item-count"><?= count($visible) ?> pengajuan</span>
    </div>
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="page" value="dashboard">
        <label class="search-control"><span class="sr-only">Cari pengajuan</span><?= icon('search') ?><input type="search" name="q" maxlength="120" value="<?= h($search) ?>" placeholder="<?= $isStudent ? 'Cari nomor atau semester' : 'Cari nama, NPM, atau nomor' ?>"></label>
        <label class="filter-control"><span class="sr-only">Filter status</span><select name="status">
            <option value="">Semua status</option>
            <?php foreach (STATES as $key => [$label]): ?>
                <option value="<?= h($key) ?>" <?= $filter === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select></label>
        <button class="button secondary" type="submit">Terapkan</button>
        <?php if ($filter || $search !== ''): ?><a class="button text-button" href="<?= h(app_url()) ?>">Reset</a><?php endif; ?>
    </form>
    <div class="table-scroll">
        <table role="table">
            <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Pengajuan</th><?php if (!$isStudent): ?><th role="columnheader" scope="col">Mahasiswa</th><?php endif; ?><th role="columnheader" scope="col">Semester</th><th role="columnheader" scope="col">Diajukan</th><th role="columnheader" scope="col">Status</th><th role="columnheader" scope="col"><span class="sr-only">Tindakan</span></th></tr></thead>
            <tbody role="rowgroup">
                <?php foreach ($visible as $item): ?>
                    <tr role="row">
                        <td role="cell" class="request-number"><strong><?= h(request_code($item['id'])) ?></strong></td>
                        <?php if (!$isStudent): ?><td role="cell" class="request-student"><?= h($item['student_name']) ?><small class="cell-note"><?= h($item['npm']) ?></small></td><?php endif; ?>
                        <td role="cell" class="request-term"><?= h($item['semester']) ?></td>
                        <td role="cell" class="request-date"><?= h(app_date($item['created_at'])) ?></td>
                        <td role="cell" class="request-status"><?= status_badge($item['status']) ?></td>
                        <td role="cell" class="request-action"><a class="table-link" aria-label="Lihat <?= h(request_code($item['id'])) ?>" href="<?= h(app_url('detail', ['id' => $item['id']])) ?>">Detail <?= icon('arrow') ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$visible): ?>
            <div class="empty"><span class="stat-icon blue"><?= icon('folder') ?></span><strong>Belum ada pengajuan yang cocok</strong><p><?= $filter || $search !== '' ? 'Coba kata kunci atau filter lain.' : 'Pengajuan yang tersedia akan muncul di sini.' ?></p></div>
        <?php endif; ?>
    </div>
</section>

