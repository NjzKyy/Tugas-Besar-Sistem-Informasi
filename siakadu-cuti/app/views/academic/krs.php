<?php
$items = $context['items'];
$credits = array_sum(array_column($items, 'credits'));
$limit = $term['max_credits'] ?? 0;
$editable = $context['editable'];
$chosen = array_column($items, null, 'id');
$path = app_url('krs', ['term' => $termId]);
$statusLabel = $context['final'] && !$context['history'] ? 'Final (riwayat)' : KRS_STATUSES[$context['review']];
?>
<?php if ($context['leave']): ?>
    <p class="academic-message" role="status"><strong>Status semester Cuti.</strong> KRS semester ini hanya bisa dibaca.</p>
<?php elseif ($context['review'] === 'submitted'): ?>
    <p class="academic-message" role="status"><strong>KRS sedang ditinjau.</strong> Tunggu keputusan dosen PA.</p>
<?php elseif ($context['review'] === 'revision'): ?>
    <p class="academic-message" role="status"><strong>PA meminta revisi.</strong> Baca catatan pada riwayat, ubah pilihan kelas, lalu ajukan kembali.</p>
<?php endif; ?>
<?php if ($context['advisor']): ?><p class="advisor-line">Dosen PA · <strong><?= h($context['advisor']['name']) ?></strong></p><?php endif; ?>
<div class="stats-grid academic-stats">
    <div class="stat card"><span class="stat-icon blue"><?= icon('file') ?></span><div><small>SKS diambil</small><strong><?= h($credits) ?> SKS</strong></div></div>
    <div class="stat card"><span class="stat-icon amber"><?= icon('plus') ?></span><div><small>Sisa batas</small><strong><?= h(max(0, $limit - $credits)) ?> SKS</strong></div></div>
    <div class="stat card"><span class="stat-icon green"><?= icon('check') ?></span><div><small>Status KRS</small><strong><?= h($statusLabel) ?></strong></div></div>
</div>
<section class="card content-card academic-section">
    <h2>Kelas di KRS</h2>
    <?php if ($items): ?>
        <div class="academic-list">
            <?php foreach ($items as $class): ?>
                <article class="academic-row">
                    <div><span class="course-code"><?= h($class['code']) ?> · Kelas <?= h($class['section']) ?></span>
                    <h3><?= h($class['course_name']) ?></h3>
                    <p><?= h(WEEKDAYS[$class['weekday']]) ?>, <?= h(class_time($class)) ?> · <?= h($class['room']) ?> · <?= h($class['lecturer_name']) ?></p></div>
                    <span class="study-pill"><?= h($class['credits']) ?> SKS</span>
                    <?php if ($editable): ?>
                        <form method="post" action="<?= h($path) ?>"><?= form_token() ?>
                            <input type="hidden" name="class_id" value="<?= h($class['id']) ?>">
                            <button class="button danger small-button" name="action" value="krs_remove">Hapus</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?><p class="muted">Belum ada kelas di KRS semester ini.</p><?php endif; ?>
    <?php if ($editable && $items): ?>
        <form class="actions" method="post" action="<?= h($path) ?>"><?= form_token() ?>
            <button class="button primary" name="action" value="krs_submit" data-confirm="Ajukan kelas pada KRS semester ini untuk ditinjau dosen PA?">Ajukan ke Dosen PA <?= icon('arrow') ?></button>
        </form>
    <?php elseif ($context['final']): ?>
        <div class="actions"><a class="button secondary" href="<?= h(app_url('schedule', ['term' => $termId])) ?>">Lihat Jadwal <?= icon('arrow') ?></a>
            <a class="button primary" href="<?= h(app_url('krsprint', ['term' => $termId])) ?>">Cetak KRS</a></div>
    <?php elseif (!$context['leave'] && $context['review'] !== 'submitted' && !$editable): ?>
        <p class="muted"><?= $context['isProfileTerm'] ? 'Pengisian KRS tersedia saat periode semester dibuka.' : 'Pengisian KRS tersedia pada semester aktif akun ini.' ?></p>
    <?php endif; ?>
</section>
<?php if ($editable): ?>
<section class="card content-card academic-section">
    <h2>Katalog kelas</h2>
    <form class="catalog-search" method="get" action="index.php">
        <input type="hidden" name="page" value="krs"><input type="hidden" name="term" value="<?= h($termId) ?>">
        <label class="search-control"><?= icon('search') ?><span class="sr-only">Cari kelas</span><input type="search" name="q" maxlength="120" value="<?= h($context['search']) ?>" placeholder="Cari mata kuliah atau dosen"></label>
        <button class="button secondary" type="submit">Cari</button>
        <?php if ($context['search'] !== ''): ?><a class="button text-button" href="<?= h($path) ?>">Reset</a><?php endif; ?>
    </form>
    <div class="academic-list">
        <?php foreach ($context['classes'] as $class):
            $remaining = (int) $class['capacity'] - (int) $class['enrolled']; ?>
            <article class="academic-row">
                <div><span class="course-code"><?= h($class['code']) ?> · Kelas <?= h($class['section']) ?></span>
                    <h3><?= h($class['course_name']) ?></h3>
                    <p><?= h(WEEKDAYS[$class['weekday']]) ?>, <?= h(class_time($class)) ?> · <?= h($class['room']) ?> · <?= h($class['lecturer_name']) ?></p></div>
                <div class="row-numbers"><span class="study-pill"><?= h($class['credits']) ?> SKS</span><small><?= h(max(0, $remaining)) ?>/<?= h($class['capacity']) ?> kursi tersedia</small></div>
                <?php if (isset($chosen[$class['id']])): ?><span class="quiet-state">Di draf</span>
                <?php elseif ($remaining <= 0): ?><span class="quiet-state">Penuh</span>
                <?php else: ?>
                    <form method="post" action="<?= h($path) ?>"><?= form_token() ?>
                        <input type="hidden" name="class_id" value="<?= h($class['id']) ?>">
                        <button class="button secondary small-button" name="action" value="krs_add" aria-label="Tambah <?= h($class['course_name'] . ' kelas ' . $class['section']) ?>"><?= icon('plus') ?> Tambah</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if (!$context['classes']): ?><p class="muted">Belum ada kelas yang cocok.</p><?php endif; ?>
    </div>
</section>
<?php endif; ?>
<?php if ($context['history']): ?>
    <section class="card content-card academic-section"><h2>Riwayat Perwalian</h2><?php require __DIR__ . '/krs_history.php'; ?></section>
<?php endif; ?>

