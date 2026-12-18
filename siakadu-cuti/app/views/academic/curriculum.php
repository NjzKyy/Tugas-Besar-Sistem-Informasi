<?php $profile = $context['profile']; ?>
<?php if (!$profile): ?>
    <section class="card content-card"><h2>Kurikulum belum ditetapkan</h2><p class="muted">Staf akademik dapat menetapkan versi kurikulum untuk akun ini.</p></section>
<?php else: ?>
    <section class="card content-card academic-section">
        <div class="study-heading"><div><h2>S1 Teknik Informatika</h2>
            <p class="muted"><?= h($profile['curriculum_title']) ?> · <?= h($profile['target_credits']) ?> SKS</p></div>
            <a class="button secondary small-button" href="<?= h($profile['source_url']) ?>">Sumber prodi <?= icon('arrow') ?></a>
        </div>
        <?php if ($profile['curriculum_title'] === 'Referensi kurikulum publik Unila'): ?>
            <p class="muted">Versi untuk angkatan <?= h($profile['entry_year']) ?> belum terverifikasi. Kode resmi ditampilkan jika tersedia pada data kurikulum.</p>
        <?php endif; ?>
        <form class="curriculum-filters" method="get" action="index.php">
            <input type="hidden" name="page" value="curriculum">
            <label>Semester
                <select name="semester"><option value="">Semua semester</option>
                    <?php for ($semesterNumber = 1; $semesterNumber <= 8; $semesterNumber++): ?>
                        <option value="<?= h($semesterNumber) ?>" <?= $semesterNumber === $context['group'] ? 'selected' : '' ?>>Semester <?= h($semesterNumber) ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>Kategori
                <select name="category"><option value="">Semua kategori</option>
                    <?php foreach (COURSE_CATEGORIES as $value => $label): ?><option value="<?= h($value) ?>" <?= $value === $context['category'] ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Konsentrasi
                <select name="track"><option value="">Semua konsentrasi</option>
                    <?php foreach ($context['tracks'] as $track): ?><option value="<?= h($track) ?>" <?= $track === $context['track'] ? 'selected' : '' ?>><?= h($track) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Cari mata kuliah<input type="search" name="q" value="<?= h($context['search']) ?>" maxlength="100" placeholder="Nama atau kode resmi"></label>
            <button class="button primary" type="submit">Terapkan</button>
            <?php if ($context['group'] || $context['category'] || $context['track'] || $context['search'] !== ''): ?>
                <a class="button text-button" href="<?= h(app_url('curriculum')) ?>">Reset</a>
            <?php endif; ?>
        </form>
    </section>
    <?php foreach ($context['groups'] as $semesterNumber => $rows): ?>
        <section class="card content-card academic-section">
            <header class="study-heading"><h2>Semester <?= h($semesterNumber) ?></h2><span class="study-pill"><?= count($rows) ?> entri</span></header>
            <?php if ((int) $semesterNumber === 5 || (int) $semesterNumber === 6): ?>
                <p class="field-help muted">Pada semester ini, ambil paket wajib dari konsentrasi yang dipilih.</p>
            <?php elseif ((int) $semesterNumber === 7): ?>
                <p class="field-help muted">Daftar pilihan bebas menampilkan seluruh opsi. Tabel prodi menempatkan dua mata kuliah pilihan pada semester ini.</p>
            <?php endif; ?>
            <div class="academic-list">
                <?php foreach ($rows as $course): ?>
                    <article class="academic-row catalog-row">
                        <div>
                            <span class="course-code"><?= h(COURSE_CATEGORIES[$course['category']]) ?><?= $course['track'] !== '' ? ' · ' . h($course['track']) : '' ?></span>
                            <h3><?= h($course['name']) ?></h3>
                            <?php if ($course['official_code'] || $course['schedule_note']): ?>
                                <p><?= h(implode(' · ', array_filter([$course['official_code'], $course['schedule_note']]))) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="study-pill"><?= h($course['credits']) ?> SKS</span>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <?php if (!$context['groups']): ?><section class="card content-card"><p class="muted">Tidak ada mata kuliah yang cocok dengan filter.</p></section><?php endif; ?>
<?php endif; ?>

