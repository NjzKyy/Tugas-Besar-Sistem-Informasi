<section class="card content-card print-document" aria-labelledby="print-krs-heading">
    <div class="document-brand">
        <img src="assets/logo-unila.png" width="45" height="45" alt="Universitas Lampung">
        <div><h2 id="print-krs-heading">Kartu Rencana Studi</h2><p>Prototipe · Data Simulasi</p></div>
    </div>
    <dl class="document-facts">
        <div><dt>Nama</dt><dd><?= h($user['name']) ?></dd></div><div><dt>NPM</dt><dd><?= h($context['student']['npm']) ?></dd></div>
        <div><dt>Periode</dt><dd><?= h($term['label']) ?></dd></div><div><dt>Total beban studi</dt><dd><?= h(array_sum(array_column($context['items'], 'credits'))) ?> SKS</dd></div>
    </dl>
    <?php if ($context['plan']['review_status'] === 'approved'):
        $events = krs_history((int) $context['plan']['id']);
        $approval = current(array_filter($events, static fn(array $event): bool => $event['event'] === 'approved'));
        if ($approval): ?>
            <p>Disetujui oleh <strong><?= h($approval['actor']) ?></strong> pada <?= h(app_date($approval['created_at'])) ?>.</p>
        <?php else: ?><p>Rekap KRS final dari instalasi sebelumnya.</p><?php endif; ?>
    <?php endif; ?>
    <div class="document-table-wrap">
        <table role="table" class="document-table">
            <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Mata kuliah</th><th role="columnheader" scope="col">Kelas</th><th role="columnheader" scope="col">SKS</th><th role="columnheader" scope="col">Hari dan jam</th><th role="columnheader" scope="col">Ruang</th></tr></thead>
            <tbody role="rowgroup"><?php foreach ($context['items'] as $class): ?>
                <tr role="row"><td role="cell"><span class="course-code"><?= h($class['code']) ?></span><br><strong><?= h($class['course_name']) ?></strong></td>
                    <td role="cell" data-label="Kelas"><?= h($class['section']) ?></td><td role="cell" data-label="SKS"><?= h($class['credits']) ?></td>
                    <td role="cell" data-label="Hari dan jam"><?= h(WEEKDAYS[$class['weekday']] . ', ' . class_time($class)) ?></td><td role="cell" data-label="Ruang"><?= h($class['room']) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <div class="actions print-actions">
        <a class="button secondary" href="<?= h(app_url('krs', ['term' => $termId])) ?>">Kembali ke KRS</a>
        <button type="button" class="button primary" data-print>Cetak atau Simpan PDF</button>
    </div>
</section>

