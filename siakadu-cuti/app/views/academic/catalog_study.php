<div class="detail-grid catalog-layout">
    <section class="card content-card">
        <h2><?= h(CATALOG_TABS[$tab]) ?></h2>
        <?php if (!$context['rows']): ?><p class="muted">Belum ada data pada pilihan ini.</p><?php endif; ?>
        <div class="academic-list">
            <?php foreach ($context['rows'] as $row): ?>
                <article class="academic-row catalog-row">
                    <?php if ($tab === 'curricula'): ?>
                        <div><span class="course-code"><?= h($row['code']) ?></span><h3><?= h($row['title']) ?></h3>
                            <p><?= h($row['target_credits']) ?> SKS · <a href="<?= h($row['source_url']) ?>">Lihat sumber</a></p></div>
                        <a class="button secondary small-button" href="<?= h(app_url('academic', $params + ['edit' => $row['id']])) ?>">Edit</a>
                    <?php else: ?>
                        <div><h3><?= h($row['student']) ?></h3><p><?= h($row['title'] ?? 'Kurikulum belum ditetapkan') ?>
                            <?= $row['entry_year'] ? ' · Angkatan ' . h($row['entry_year']) : '' ?></p>
                            <?php if ($row['current_term']): ?><small>Periode aktif <?= h($row['current_term']) ?></small><?php endif; ?></div>
                        <span class="study-pill advisor-pill"><?= h($row['advisor']) ?></span>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="card content-card">
        <h2><?= $tab === 'curricula' ? ($edit ? 'Edit Versi' : 'Salin Versi Kurikulum') : 'Tetapkan Dosen PA' ?></h2>
        <?php if ($tab === 'advisors' && (!$term || !$context['students'] || !$context['lecturers'])): ?>
            <p class="muted">Siapkan semester, mahasiswa, dan akun dosen sebelum menetapkan PA.</p>
        <?php else: ?>
            <form method="post" class="form-stack catalog-form" action="<?= h($formUrl) ?>">
                <?= form_token() ?>
                <?php if ($tab === 'curricula'): ?>
                    <label for="version-code">Kode versi internal</label><input id="version-code" name="code" maxlength="24" value="<?= h($edit['code'] ?? '') ?>" required>
                    <label for="version-title">Nama versi</label><input id="version-title" name="title" maxlength="120" value="<?= h($edit['title'] ?? '') ?>" required>
                    <label for="version-source">URL sumber</label><input type="url" id="version-source" name="source" maxlength="255" value="<?= h($edit['source_url'] ?? '') ?>" required>
                    <label for="version-sks">Total SKS rencana</label><input id="version-sks" name="target_credits" type="number" min="1" max="250" value="<?= h($edit['target_credits'] ?? 144) ?>" required>
                    <?php if (!$edit): ?>
                        <label for="copy-from">Salin daftar dari versi</label><select id="copy-from" name="copy_from" required>
                            <?php foreach ($context['curricula'] as $version): ?><option value="<?= h($version['id']) ?>"><?= h($version['title']) ?></option><?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="muted">Penugasan berlaku untuk <?= h($term['label']) ?>.</p>
                    <label for="advisor-student">Mahasiswa</label><select id="advisor-student" name="student_id" required>
                        <?php foreach ($context['students'] as $person): ?><option value="<?= h($person['id']) ?>"><?= h($person['name'] . ' · ' . $person['npm']) ?></option><?php endforeach; ?>
                    </select>
                    <label for="advisor-lecturer">Dosen PA</label><select id="advisor-lecturer" name="lecturer_id" required>
                        <?php foreach ($context['lecturers'] as $lecturer): ?><option value="<?= h($lecturer['id']) ?>"><?= h($lecturer['name']) ?></option><?php endforeach; ?>
                    </select>
                    <label class="check-row"><input type="checkbox" name="set_profile" value="1"> Perbarui profil dan jadikan periode ini semester aktif</label>
                    <label for="advisor-curriculum">Versi kurikulum untuk pembaruan profil</label><select id="advisor-curriculum" name="curriculum_id">
                        <?php foreach ($context['curricula'] as $version): ?><option value="<?= h($version['id']) ?>"><?= h($version['title']) ?></option><?php endforeach; ?>
                    </select>
                    <label for="advisor-entry">Angkatan untuk pembaruan profil</label><input id="advisor-entry" type="number" name="entry_year" min="2000" max="2099" placeholder="2025">
                <?php endif; ?>
                <div class="actions">
                    <?php if ($edit): ?><a class="button secondary" href="<?= h(app_url('academic', $params)) ?>">Batal</a><?php endif; ?>
                    <button class="button primary" name="action" value="<?= h('save_' . $tab) ?>">Simpan <?= icon('check') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>

