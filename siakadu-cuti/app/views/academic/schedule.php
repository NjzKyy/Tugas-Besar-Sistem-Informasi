<?php
$days = [];
foreach ($context['items'] as $class) {
    $days[$class['weekday']][] = $class;
}
?>
<?php if ($context['leave']): ?><p class="academic-message" role="status"><strong>Status semester Cuti.</strong> Jadwal berikut berasal dari KRS yang tercatat pada semester ini.</p><?php endif; ?>
<?php if (!$days): ?>
    <section class="card content-card academic-section"><h2>Jadwal belum tersedia</h2>
        <p class="muted">Kelas tampil setelah KRS semester ini disetujui dosen PA.</p>
        <?php if ($termId): ?><div class="actions"><a class="button secondary" href="<?= h(app_url('krs', ['term' => $termId])) ?>">Buka KRS <?= icon('arrow') ?></a></div><?php endif; ?>
    </section>
<?php else: ?>
    <div class="week-grid" aria-label="Jadwal mingguan">
        <?php foreach ($days as $day => $classes): ?>
            <section class="card day-card">
                <div class="day-heading"><h2><?= h(WEEKDAYS[$day]) ?></h2><span class="study-pill"><?= count($classes) ?> kelas</span></div>
                <?php foreach ($classes as $class): ?>
                    <article class="class-session">
                        <time><?= h(class_time($class)) ?> WIB</time>
                        <h3><?= h($class['course_name']) ?></h3>
                        <p><?= h($class['code']) ?> · Kelas <?= h($class['section']) ?></p>
                        <dl><div><dt>Ruang</dt><dd><?= h($class['room']) ?></dd></div><div><dt>Dosen</dt><dd><?= h($class['lecturer_name']) ?></dd></div></dl>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

