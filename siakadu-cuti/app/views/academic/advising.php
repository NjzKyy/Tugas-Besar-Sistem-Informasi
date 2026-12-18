<?php $plan = $context['plan']; ?>
<?php if (!$plan): ?>
    <section class="card content-card academic-section">
        <h2>KRS Mahasiswa Bimbingan</h2>
        <?php if (!$context['queue']): ?><p class="muted">Belum ada KRS yang diajukan oleh mahasiswa bimbingan di semester ini.</p><?php endif; ?>
        <div class="academic-list">
            <?php foreach ($context['queue'] as $row): ?>
                <article class="academic-row">
                    <div><h3><?= h($row['student_name']) ?></h3><p><?= h($row['npm']) ?></p></div>
                    <span class="study-pill"><?= h(KRS_STATUSES[$row['review_status']]) ?></span>
                    <a class="button secondary small-button" href="<?= h(app_url('advising', ['term' => $termId, 'plan' => $row['id']])) ?>">Tinjau KRS <?= icon('arrow') ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php else: ?>
    <a class="back-link" href="<?= h(app_url('advising', ['term' => $termId])) ?>"><?= icon('back') ?> Daftar mahasiswa bimbingan</a>
    <?php if ($context['leave']): ?><p class="academic-message" role="status"><strong>Mahasiswa berstatus Cuti.</strong> KRS semester ini hanya bisa dibaca.</p><?php endif; ?>
    <div class="detail-grid">
        <section class="card content-card">
            <header class="study-heading"><div><h2><?= h($plan['student_name']) ?></h2><p class="muted"><?= h($plan['npm']) ?> · <?= h(array_sum(array_column($context['items'], 'credits'))) ?> SKS</p></div>
                <span class="study-pill"><?= h(KRS_STATUSES[$plan['review_status']]) ?></span></header>
            <div class="academic-list">
                <?php foreach ($context['items'] as $item): ?>
                    <article class="academic-row catalog-row">
                        <div><h3><?= h($item['course_name']) ?> · Kelas <?= h($item['section']) ?></h3>
                            <p><?= h(WEEKDAYS[$item['weekday']]) ?>, <?= h(class_time($item)) ?> · <?= h($item['room']) ?></p></div>
                        <span class="study-pill"><?= h($item['credits']) ?> SKS</span>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($context['canDecide']): ?>
                <form class="form-stack review-form" method="post" action="<?= h(app_url('advising', ['term' => $termId, 'plan' => $plan['id']])) ?>">
                    <?= form_token() ?>
                    <label for="review-note">Catatan untuk mahasiswa</label>
                    <textarea id="review-note" name="note" rows="3" maxlength="1500" placeholder="Wajib diisi jika meminta revisi"></textarea>
                    <div class="actions">
                        <button class="button secondary" name="action" value="pa_revision" data-confirm="Kembalikan KRS untuk direvisi mahasiswa?">Minta Revisi</button>
                        <button class="button primary" name="action" value="pa_approve" data-confirm="Setujui KRS dan terbitkan jadwal mahasiswa?">Setujui KRS <?= icon('check') ?></button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
        <aside class="card content-card">
            <h2>Riwayat Perwalian</h2>
            <?php if ($context['history']): ?><?php require __DIR__ . '/krs_history.php'; ?>
            <?php else: ?><p class="muted">Belum ada catatan perwalian. Rekap KRS lama tetap tersedia.</p><?php endif; ?>
        </aside>
    </div>
<?php endif; ?>

