<?php $class = $context['class']; ?>
<?php if (!$class): ?>
    <section class="card content-card academic-section">
        <h2>Kelas yang diampu</h2>
        <?php if (!$context['classes']): ?><p class="muted">Belum ada kelas yang ditugaskan pada semester ini.</p><?php endif; ?>
        <div class="academic-list">
            <?php foreach ($context['classes'] as $entry): ?>
                <article class="academic-row">
                    <div><span class="course-code"><?= h($entry['code']) ?> · Kelas <?= h($entry['section']) ?></span><h3><?= h($entry['course_name']) ?></h3>
                        <p><?= h(WEEKDAYS[$entry['weekday']]) ?>, <?= h(class_time($entry)) ?> · <?= h($entry['room']) ?></p></div>
                    <span class="study-pill"><?= h($entry['enrolled']) ?> peserta</span>
                    <a class="button secondary small-button" href="<?= h(app_url('grades', ['term' => $termId, 'class' => $entry['id']])) ?>">Kelola nilai <?= icon('arrow') ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php else: ?>
    <section class="card content-card academic-section">
        <a class="back-link" href="<?= h(app_url('grades', ['term' => $termId])) ?>"><?= icon('back') ?> Kelas yang diampu</a>
        <h2><?= h($class['course_name']) ?> · Kelas <?= h($class['section']) ?></h2>
        <?php if (!$context['roster']): ?><p class="muted">Belum ada mahasiswa dengan KRS yang disetujui di kelas ini.</p>
        <?php else: ?>
            <p class="muted">Mahasiswa dapat melihat nilai setelah diterbitkan. Kolom kosong melewati penerbitan.</p>
            <form method="post" action="<?= h(app_url('grades', ['term' => $termId, 'class' => $class['id']])) ?>">
                <?= form_token() ?>
                <div class="academic-list grade-roster">
                    <?php foreach ($context['roster'] as $item): ?>
                        <article class="academic-row grade-row">
                            <div><h3><?= h($item['student_name']) ?></h3><p><?= h($item['npm']) ?></p></div>
                            <label for="grade-<?= h($item['id']) ?>">Draf nilai
                                <select id="grade-<?= h($item['id']) ?>" name="grade[<?= h($item['id']) ?>]">
                                    <option value="">Belum diisi</option>
                                    <?php foreach (GRADE_POINTS as $grade => $points): ?><option value="<?= h($grade) ?>" <?= $item['grade_draft'] === $grade ? 'selected' : '' ?>><?= h($grade) ?></option><?php endforeach; ?>
                                </select>
                            </label>
                            <div class="published-mark"><small>Nilai terbit</small><strong><?= h($item['grade_published'] ?? 'Belum terbit') ?></strong></div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="actions">
                    <button class="button secondary" name="action" value="grade_draft">Simpan Draf</button>
                    <button class="button primary" name="action" value="grade_publish" data-confirm="Terbitkan nilai yang terisi ke KHS mahasiswa?">Terbitkan Nilai <?= icon('arrow') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

