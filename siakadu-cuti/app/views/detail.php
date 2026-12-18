<?php
$state = $request['status'];
$canReview = $user['role'] === 'staff' && $state === 'pending_review';
$canDecide = $user['role'] === 'head' && $state === 'pending_head';
$canArchive = $user['role'] === 'head' && $state === 'approved' && !$request['sk_archived_at'];
$canUpdate = $user['role'] === 'operator' && $state === 'approved' && !$request['academic_updated_at'];
?>
<a class="back-link" href="<?= h(app_url()) ?>"><?= icon('back') ?> Kembali ke dasbor</a>
<div class="page-heading detail-heading">
    <div><div class="eyebrow"><?= h(request_code($requestId)) ?></div><h1>Detail Pengajuan</h1><p>Diajukan <?= h(app_date($request['created_at'])) ?> · <?= h($request['semester']) ?></p></div>
    <?= status_badge($state) ?>
</div>
<div class="detail-grid">
    <div class="detail-main">
        <section class="card content-card">
            <h2>Informasi pengajuan</h2>
            <dl class="facts two-column">
                <div><dt>Mahasiswa</dt><dd><?= h($request['student_name']) ?></dd></div>
                <div><dt>NPM</dt><dd><?= h($request['npm']) ?></dd></div>
                <div><dt>Status pengajuan</dt><dd><?= h(STATES[$state][0]) ?></dd></div>
                <div><dt>Status akademik saat ini</dt><dd><?= h(academic_label($request['academic_status'])) ?></dd></div>
                <?php if ($user['role'] === 'staff'): ?><div><dt>Status UKT</dt><dd><?= $request['has_arrears'] ? 'Ada tunggakan' : 'Bebas tunggakan' ?></dd></div><?php endif; ?>
            </dl>
            <h3>Alasan cuti</h3><p class="preserve-space"><?= h($request['reason']) ?></p>
        </section>
        <section class="card content-card">
            <h2>Dokumen</h2>
            <ul class="document-list">
                <?php foreach ($files as $f): ?>
                    <li><span class="stat-icon blue"><?= icon('file') ?></span><span><strong><?= h(FILE_KINDS[$f['kind']]) ?></strong><small><?= h($f['display_name']) ?></small></span>
                        <a class="table-link" href="<?= h(app_url('file', ['id' => $requestId, 'file' => $f['id']])) ?>" aria-label="Unduh <?= h(FILE_KINDS[$f['kind']]) ?>"><?= icon('download') ?> Unduh</a></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($state === 'approved'): ?><p class="muted">SK tersedia bagi mahasiswa setelah pengarsipan dan pembaruan status akademik selesai.</p><?php endif; ?>
        </section>
        <?php if ($canReview || $canDecide || $canArchive || $canUpdate): ?>
            <section class="card content-card action-card">
                <h2><?= $canReview ? 'Verifikasi Berkas' : ($canDecide ? 'Keputusan Kaprodi' : ($canArchive ? 'Arsipkan SK' : 'Perbarui Status Akademik')) ?></h2>
                <form class="form-stack" method="post" enctype="multipart/form-data" action="<?= h(app_url('detail', ['id' => $requestId])) ?>">
                    <?= form_token() ?>
                    <?php if ($canReview || $canDecide): ?>
                        <?php if ($canReview && !$request['has_arrears']): ?>
                            <label class="check-row"><input type="checkbox" name="verified" value="1"> Berkas sudah lengkap dan status UKT sudah diperiksa.</label>
                        <?php endif; ?>
                        <label for="note">Catatan keputusan</label>
                        <textarea id="note" name="note" rows="3" maxlength="1500" placeholder="Wajib diisi jika pengajuan ditolak"></textarea>
                        <div class="actions">
                            <button type="submit" class="button danger" name="action" value="<?= $canReview ? 'reject_staff' : 'reject_head' ?>" data-confirm="Tolak pengajuan ini dan tampilkan alasannya di portal mahasiswa?">Tolak</button>
                            <?php if (!$canReview || !$request['has_arrears']): ?>
                                <button type="submit" class="button primary" name="action" value="<?= $canReview ? 'forward' : 'approve' ?>" data-confirm="<?= $canReview ? 'Teruskan pengajuan ini ke Kaprodi?' : 'Setujui pengajuan cuti akademik ini?' ?>"><?= $canReview ? 'Teruskan ke Kaprodi' : 'Setujui' ?></button>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($canArchive): ?>
                        <?php upload_field('decree', 'Surat keputusan cuti'); ?>
                        <div class="actions"><button type="submit" class="button primary" name="action" value="archive" data-confirm="Arsipkan PDF ini sebagai SK cuti mahasiswa?">Arsipkan SK</button></div>
                    <?php else: ?>
                        <p>Ubah status akademik mahasiswa dari <strong>Aktif</strong> menjadi <strong>Cuti</strong>.</p>
                        <div class="actions"><button type="submit" class="button primary" name="action" value="set_leave" data-confirm="Ubah status akademik mahasiswa menjadi Cuti?">Ubah Menjadi Cuti</button></div>
                    <?php endif; ?>
                </form>
            </section>
        <?php endif; ?>
    </div>
    <aside class="card content-card timeline-card">
        <h2>Riwayat Proses</h2>
        <?php if ($state === 'approved'): ?>
            <ul class="completion-list">
                <li><?= $request['sk_archived_at'] ? '✓' : '○' ?> SK <?= $request['sk_archived_at'] ? 'sudah diarsipkan' : 'menunggu pengarsipan' ?></li>
                <li><?= $request['academic_updated_at'] ? '✓' : '○' ?> Status akademik <?= $request['academic_updated_at'] ? 'sudah diperbarui' : 'menunggu pembaruan' ?></li>
            </ul>
        <?php endif; ?>
        <ol class="timeline">
            <?php foreach ($history as $event): ?>
                <li><span class="timeline-dot" aria-hidden="true"></span><time datetime="<?= h(str_replace(' ', 'T', $event['created_at'])) ?>"><?= h(app_date($event['created_at'])) ?> · <?= h(substr($event['created_at'], 11, 5)) ?> WIB</time>
                    <strong><?= h(EVENTS[$event['event']] ?? $event['event']) ?></strong><small><?= h($event['actor']) ?> · <?= h(ROLES[$event['actor_role']]) ?></small>
                    <?php if ($event['note']): ?><p class="preserve-space"><?= h($event['note']) ?></p><?php endif; ?></li>
            <?php endforeach; ?>
        </ol>
    </aside>
</div>

