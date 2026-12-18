<?php
$items = $context['items'];
$publishedCredits = 0;
$weighted = 0;
$publishedCount = 0;
foreach ($items as $class) {
    if ($class['grade_published'] !== null) {
        $publishedCredits += (int) $class['credits'];
        $weighted += GRADE_POINTS[$class['grade_published']] * (int) $class['credits'];
        $publishedCount++;
    }
}
$ips = $publishedCredits ? number_format($weighted / $publishedCredits, 2, ',', '.') : 'Belum tersedia';
?>
<div class="stats-grid academic-stats khs-stats">
    <div class="stat card"><span class="stat-icon blue"><?= icon('time') ?></span><div><small><?= $publishedCount && $publishedCount < count($items) ? 'IPS sementara' : 'IPS semester' ?></small><strong><?= h($ips) ?></strong></div></div>
    <div class="stat card"><span class="stat-icon amber"><?= icon('file') ?></span><div><small>Total SKS KRS</small><strong><?= h(array_sum(array_column($items, 'credits'))) ?></strong></div></div>
    <div class="stat card"><span class="stat-icon green"><?= icon('check') ?></span><div><small>SKS dengan nilai terbit</small><strong><?= h($publishedCredits) ?></strong></div></div>
</div>
<section class="card content-card academic-section">
    <header class="study-heading"><h2>Kartu Hasil Studi</h2><a class="button secondary small-button" href="<?= h(app_url('transcript')) ?>">IPK dan Transkrip <?= icon('arrow') ?></a></header>
    <?php if (!$items): ?><p class="muted">Belum ada KRS yang disetujui pada semester ini.</p><?php endif; ?>
    <div class="academic-list">
        <?php foreach ($items as $class):
            $grade = $class['grade_published']; ?>
            <article class="academic-row khs-row">
                <div><span class="course-code"><?= h($class['code']) ?> · Kelas <?= h($class['section']) ?></span>
                    <h3><?= h($class['course_name']) ?></h3><p><?= h($class['credits']) ?> SKS</p></div>
                <?php if ($grade === null): ?><span class="quiet-state">Belum terbit</span>
                <?php else: ?><div class="grade-label"><strong><?= h($grade) ?></strong><span>Bobot <?= h(number_format(GRADE_POINTS[$grade], 2, ',', '.')) ?></span></div><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

