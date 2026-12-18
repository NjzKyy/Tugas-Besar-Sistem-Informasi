<?php
$tab = $context['tab'];
$edit = $context['edit'];
$params = ['tab' => $tab] + ($termId ? ['term' => $termId] : []);
$formUrl = app_url('academic', $params + ($edit ? ['edit' => $edit['id']] : []));
if (in_array($tab, ['curricula', 'advisors'], true)) {
    require __DIR__ . '/catalog_study.php';
    return;
}
?>
<div class="detail-grid catalog-layout">
    <section class="card content-card">
        <h2><?= h(CATALOG_TABS[$tab]) ?></h2>
        <?php if (!$context['rows']): ?><p class="muted">Belum ada data untuk bagian ini.</p><?php endif; ?>
        <div class="academic-list">
        <?php foreach ($context['rows'] as $row): ?>
            <article class="academic-row catalog-row">
                <div>
                    <?php if ($tab === 'terms'): ?>
                        <h3><?= h($row['label']) ?></h3>
                        <p><?= h($row['max_credits']) ?> SKS maksimum · <?= krs_is_open($row) ? 'KRS dibuka' : 'KRS ditutup' ?><?= $row['allow_leave'] ? ' · Cuti tersedia' : '' ?></p>
                        <?php if ($row['krs_opens_at']): ?><small><?= h(app_date($row['krs_opens_at'])) ?> – <?= h(app_date($row['krs_closes_at'])) ?></small><?php endif; ?>
                    <?php elseif ($tab === 'courses'): ?>
                        <span class="course-code"><?= h($row['code']) ?></span><h3><?= h($row['name']) ?></h3>
                        <p><?= h($row['credits']) ?> SKS</p>
                    <?php else: ?>
                        <span class="course-code"><?= h($row['code']) ?> · Kelas <?= h($row['section']) ?></span>
                        <h3><?= h($row['course_name']) ?></h3>
                        <p><?= h(WEEKDAYS[$row['weekday']]) ?>, <?= h(class_time($row)) ?> · <?= h($row['room']) ?> · <?= h($row['lecturer_name']) ?></p>
                        <small><?= h($row['enrolled']) ?>/<?= h($row['capacity']) ?> peserta</small>
                    <?php endif; ?>
                </div>
                <a class="button secondary small-button" href="<?= h(app_url('academic', $params + ['edit' => $row['id']])) ?>">Edit</a>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
    <section class="card content-card">
        <h2><?= $edit ? 'Edit' : 'Tambah' ?> <?= h($tab === 'classes' ? 'Kelas' : CATALOG_TABS[$tab]) ?></h2>
        <?php if ($tab === 'classes' && (!$term || !$context['courses'] || !$context['lecturers'])): ?>
            <p class="muted">Siapkan semester, mata kuliah, serta akun dosen sebelum menambah kelas.</p>
        <?php else: ?>
        <form class="form-stack catalog-form" method="post" action="<?= h($formUrl) ?>">
            <?= form_token() ?>
            <?php if ($tab === 'terms'): ?>
                <?php if ($edit): ?><p class="muted"><?= h($edit['label']) ?></p><?php else: ?>
                    <label for="term-label">Nama semester</label><input id="term-label" name="label" placeholder="2027/2028 Ganjil" required maxlength="30">
                <?php endif; ?>
                <label for="term-credits">Batas SKS</label><input id="term-credits" name="max_credits" type="number" min="1" max="40" value="<?= h($edit['max_credits'] ?? 24) ?>" required>
                <label for="opens">Buka KRS (WIB)</label><input id="opens" name="opens" type="datetime-local" value="<?= h(str_replace(' ', 'T', substr($edit['krs_opens_at'] ?? '', 0, 16))) ?>">
                <label for="closes">Tutup KRS (WIB)</label><input id="closes" name="closes" type="datetime-local" value="<?= h(str_replace(' ', 'T', substr($edit['krs_closes_at'] ?? '', 0, 16))) ?>">
                <p class="field-help">Kosongkan kedua tanggal untuk menutup pengisian KRS.</p>
                <label class="check-row"><input type="checkbox" name="allow_leave" value="1" <?= !empty($edit['allow_leave']) ? 'checked' : '' ?>> Tawarkan di formulir cuti</label>
            <?php elseif ($tab === 'courses'): ?>
                <label for="course-code">Kode mata kuliah</label><input id="course-code" name="code" required maxlength="20" value="<?= h($edit['code'] ?? '') ?>">
                <label for="course-name">Nama mata kuliah</label><input id="course-name" name="name" required maxlength="100" value="<?= h($edit['name'] ?? '') ?>">
                <label for="course-credits">SKS</label><input id="course-credits" name="credits" required type="number" min="1" max="12" value="<?= h($edit['credits'] ?? 3) ?>">
            <?php else: ?>
                <?php if ($edit): ?><p class="muted"><?= h($edit['code'] . ' · ' . $edit['course_name']) ?></p><?php else: ?>
                    <label for="class-course">Mata kuliah</label><select id="class-course" name="course_id" required>
                        <option value="">Pilih mata kuliah</option>
                        <?php foreach ($context['courses'] as $course): ?><option value="<?= h($course['id']) ?>"><?= h($course['code'] . ' · ' . $course['name']) ?></option><?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <label for="class-section">Nama kelas</label><input id="class-section" name="section" placeholder="A" required maxlength="20" value="<?= h($edit['section'] ?? '') ?>">
                <label for="class-lecturer">Dosen pengampu</label><select id="class-lecturer" name="lecturer_id" required>
                    <option value="">Pilih dosen</option>
                    <?php foreach ($context['lecturers'] as $lecturer): ?><option value="<?= h($lecturer['id']) ?>" <?= $lecturer['id'] === ($edit['lecturer_id'] ?? null) ? 'selected' : '' ?>><?= h($lecturer['name']) ?></option><?php endforeach; ?>
                </select>
                <label for="weekday">Hari</label><select id="weekday" name="weekday" required>
                    <?php foreach (WEEKDAYS as $value => $day): ?><option value="<?= h($value) ?>" <?= $value === (int) ($edit['weekday'] ?? 0) ? 'selected' : '' ?>><?= h($day) ?></option><?php endforeach; ?>
                </select>
                <div class="time-fields"><label for="starts-at">Jam mulai<input id="starts-at" name="starts_at" required type="time" value="<?= h(substr($edit['starts_at'] ?? '', 0, 5)) ?>"></label>
                    <label for="ends-at">Jam selesai<input id="ends-at" name="ends_at" required type="time" value="<?= h(substr($edit['ends_at'] ?? '', 0, 5)) ?>"></label></div>
                <label for="room">Ruang</label><input id="room" name="room" required maxlength="40" value="<?= h($edit['room'] ?? '') ?>">
                <label for="capacity">Kuota</label><input id="capacity" name="capacity" required type="number" min="1" max="500" value="<?= h($edit['capacity'] ?? 25) ?>">
            <?php endif; ?>
            <div class="actions">
                <?php if ($edit): ?><a class="button secondary" href="<?= h(app_url('academic', $params)) ?>">Batal</a><?php endif; ?>
                <button class="button primary" name="action" value="<?= h('save_' . $tab) ?>">Simpan <?= icon('check') ?></button>
            </div>
        </form>
        <?php endif; ?>
    </section>
</div>

