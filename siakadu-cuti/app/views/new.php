<a class="back-link" href="<?= h(app_url()) ?>"><?= icon('back') ?> Kembali ke dasbor</a>
<div class="page-heading"><h1>Ajukan Cuti Akademik</h1><p>Lengkapi formulir dan lampiran untuk dikirim ke staf akademik.</p></div>
<div class="detail-grid">
    <section class="card content-card">
        <h2>Formulir pengajuan</h2>
        <?php if ($student['academic_status'] !== 'active'): ?>
            <p>Pengajuan tersedia untuk mahasiswa berstatus Aktif.</p>
        <?php elseif (!$leaveTerms): ?>
            <p>Belum ada semester yang dibuka untuk pengajuan cuti.</p>
        <?php else: ?>
            <form class="form-stack" method="post" enctype="multipart/form-data" action="<?= h(app_url('new')) ?>">
                <?= form_token() ?><input type="hidden" name="action" value="create">
                <label for="semester">Semester cuti</label>
                <select id="semester" name="semester" required>
                    <option value="">Pilih semester</option>
                    <?php foreach ($leaveTerms as $term): ?>
                        <option value="<?= h($term) ?>" <?= $term === $oldTerm ? 'selected' : '' ?>><?= h($term) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="reason">Alasan cuti</label>
                <textarea id="reason" name="reason" rows="4" maxlength="1500" required placeholder="Jelaskan alasan pengajuan cuti"><?= h($oldReason) ?></textarea>
                <h3>Lampiran wajib</h3>
                <?php upload_field('form', 'Formulir pengajuan cuti'); ?>
                <?php upload_field('payment', 'Bukti pembayaran UKT terakhir'); ?>
                <div class="actions"><a href="<?= h(app_url()) ?>" class="button secondary">Batal</a><button class="button primary" type="submit">Kirim Pengajuan <?= icon('arrow') ?></button></div>
            </form>
        <?php endif; ?>
    </section>
    <aside class="card content-card student-summary">
        <h2>Data mahasiswa</h2>
        <dl class="facts"><div><dt>Nama</dt><dd><?= h($user['name']) ?></dd></div><div><dt>NPM</dt><dd><?= h($student['npm']) ?></dd></div><div><dt>Status akademik</dt><dd><?= h(academic_label($student['academic_status'])) ?></dd></div></dl>
        <p class="muted">Gunakan dokumen simulasi untuk pengujian prototipe.</p>
    </aside>
</div>

