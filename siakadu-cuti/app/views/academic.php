<?php
$context = $academicContext;
$term = $context['term'] ?? null;
$termId = $context['termId'] ?? null;
$academicCopy = [
    'krs' => ['Pilih kelas dan ajukan rencana studi ke dosen PA.', '▤'],
    'schedule' => ['Lihat jadwal mingguan dari kelas pada KRS yang disetujui.', '▦'],
    'khs' => ['Lihat nilai yang sudah diterbitkan dan IPS per semester.', '◷'],
    'curriculum' => ['Telusuri mata kuliah wajib, praktikum, konsentrasi, dan pilihan.', '▤'],
    'transcript' => ['Lihat IPK dan riwayat nilai dari semua semester.', '◷'],
    'krsprint' => ['Rekap kelas dari KRS yang disetujui.', '▤'],
    'academic' => ['Atur semester, mata kuliah, dan penawaran kelas.', '▦'],
    'grades' => ['Kelola draf dan penerbitan nilai untuk kelas yang Anda ampu.', '✓'],
    'advising' => ['Tinjau rencana studi mahasiswa bimbingan sebelum jadwal diterbitkan.', '✓'],
];
?>
<section class="academic-hero" aria-labelledby="academic-heading">
    <div><a class="academic-back" href="<?= h(app_url()) ?>"><?= icon('back') ?> Dasbor</a>
        <h1 id="academic-heading"><?= h($title) ?></h1><p><?= h($academicCopy[$page][0]) ?></p>
    </div>
    <span class="academic-mark" aria-hidden="true"><?= h($academicCopy[$page][1]) ?></span>
</section>
<?php if ($page === 'academic'): ?>
    <nav class="catalog-tabs" aria-label="Data akademik">
        <?php foreach (CATALOG_TABS as $key => $label): ?>
            <a href="<?= h(app_url('academic', ['tab' => $key] + ($termId ? ['term' => $termId] : []))) ?>" <?= $context['tab'] === $key ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
<?php if (in_array($page, ['krs','schedule','khs','grades','advising'], true)
    || ($page === 'academic' && in_array($context['tab'], ['classes','advisors'], true))): ?>
    <form class="card semester-bar" action="index.php" method="get">
        <input type="hidden" name="page" value="<?= h($page) ?>">
        <?php if ($page === 'academic'): ?><input type="hidden" name="tab" value="<?= h($context['tab']) ?>"><?php endif; ?>
        <div><label for="academic-term">Semester</label><small><?= $term ? h(krs_is_open($term) ? 'Periode KRS dibuka' : 'Periode KRS ditutup') : 'Belum ada semester' ?></small></div>
        <select name="term" id="academic-term" <?= $term ? '' : 'disabled' ?>>
            <?php foreach ($context['terms'] as $choice): ?>
                <option value="<?= h($choice['id']) ?>" <?= $termId === (int) $choice['id'] ? 'selected' : '' ?>><?= h($choice['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button secondary" type="submit" <?= $term ? '' : 'disabled' ?>>Tampilkan</button>
    </form>
<?php endif; ?>
<?php
$academicView = match ($page) {
    'krs' => 'krs', 'schedule' => 'schedule', 'khs' => 'khs',
    'academic' => 'catalog', 'grades' => 'grades', 'advising' => 'advising',
    'curriculum' => 'curriculum', 'transcript' => 'transcript', 'krsprint' => 'krsprint',
};
require __DIR__ . '/academic/' . $academicView . '.php';

