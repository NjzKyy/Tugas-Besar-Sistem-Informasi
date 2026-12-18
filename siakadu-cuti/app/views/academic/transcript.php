<?php $profile = $context['profile']; ?>
<section class="card content-card print-document" aria-labelledby="transcript-heading">
    <div class="document-brand">
        <img src="assets/logo-unila.png" width="45" height="45" alt="Universitas Lampung">
        <div><h2 id="transcript-heading">Transkrip Sementara</h2><p>Prototipe · Data Simulasi</p></div>
    </div>
    <dl class="document-facts">
        <div><dt>Nama</dt><dd><?= h($user['name']) ?></dd></div><div><dt>NPM</dt><dd><?= h($context['student']['npm']) ?></dd></div>
        <div><dt>Program studi</dt><dd><?= $profile ? 'S1 Teknik Informatika' : 'Belum ditetapkan' ?></dd></div><div><dt>Angkatan</dt><dd><?= h($profile['entry_year'] ?? 'Belum ditetapkan') ?></dd></div>
    </dl>
    <div class="transcript-summary"><div><span>IPK kumulatif</span><strong><?= h($context['gpa'] ?? 'Belum tersedia') ?></strong></div><div><span>SKS yang dihitung</span><strong><?= h($context['credits']) ?></strong></div></div>
    <?php if (!$context['rows']): ?>
        <p class="muted">Transkrip akan terisi setelah nilai pertama diterbitkan.</p>
    <?php else: ?>
        <div class="document-table-wrap">
            <table role="table" class="document-table">
                <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Mata kuliah</th><th role="columnheader" scope="col">Periode</th><th role="columnheader" scope="col">SKS</th><th role="columnheader" scope="col">Nilai</th><th role="columnheader" scope="col">Bobot</th><th role="columnheader" scope="col">Perhitungan</th></tr></thead>
                <tbody role="rowgroup">
                    <?php foreach ($context['rows'] as $item): ?>
                        <tr role="row"><td role="cell"><span class="course-code"><?= h($item['code']) ?></span><br><strong><?= h($item['course_name']) ?></strong></td>
                            <td role="cell" data-label="Periode"><?= h($item['term_label']) ?></td><td role="cell" data-label="SKS"><?= h($item['credits']) ?></td>
                            <td role="cell" data-label="Nilai"><?= h($item['grade_published']) ?></td>
                            <td role="cell" data-label="Bobot"><?= h(number_format(GRADE_POINTS[$item['grade_published']], 2, ',', '.')) ?></td>
                            <td role="cell"><?= $item['counted'] ? 'Masuk IPK' : 'Riwayat pengulangan' ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="field-help muted">IPK memakai nilai terbit dari semester pengambilan terbaru untuk setiap mata kuliah. Kode berawalan TI-REF adalah pengenal demo.</p>
    <?php endif; ?>
    <div class="actions print-actions"><button type="button" class="button primary" data-print>Cetak atau Simpan PDF</button></div>
</section>

