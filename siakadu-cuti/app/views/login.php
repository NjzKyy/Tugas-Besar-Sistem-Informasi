<main class="login-shell">
    <section class="login-intro" aria-labelledby="product-heading">
        <?php brand(); ?>
        <div class="login-intro-content">
            <div class="eyebrow light"><span class="dot"></span> Portal akademik</div>
        <h1 id="product-heading">Layanan <em>Akademik</em></h1>
        <p>Susun KRS, cek jadwal kuliah dan hasil studi, serta ajukan cuti akademik di satu portal.</p>
            <div class="hero-flow" aria-hidden="true">
            <div><span></span> KRS</div><div><span></span> Jadwal</div><div><span></span> KHS</div><div><span></span> Cuti Akademik</div>
            </div>
        </div>
        <div class="login-intro-footer"><span class="dot"></span> Sistem Informasi Akademik</div>
    </section>
    <section class="login-form-panel" aria-labelledby="login-heading">
        <div class="login-form-inner">
            <span class="demo-label"><span class="dot"></span> Prototipe tugas kelompok · Gunakan akun demo</span>
            <h2 id="login-heading">Masuk ke SIAKADU</h2>
            <p class="muted">Masuk untuk mengakses layanan akademik.</p>
            <?php require __DIR__ . '/notice.php'; ?>
            <form method="post" action="<?= h(app_url('login')) ?>" class="form-stack">
                <?= form_token() ?><input type="hidden" name="action" value="login">
                <label for="username">Nama pengguna</label>
                <input id="username" name="username" placeholder="Nama pengguna akun demo" autocomplete="username" value="<?= h($loginName) ?>" required maxlength="50">
                <label for="password">Kata sandi</label>
                <div class="password-control">
                    <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    <button type="button" data-password aria-controls="password" aria-pressed="false">Lihat</button>
                </div>
                <button type="submit" class="button primary wide">Masuk <?= icon('arrow') ?></button>
            </form>
            <?php if ($config['show_demo_accounts']): ?>
                <details class="demo-accounts">
                    <summary>Lihat akun demo</summary>
                    <p>Kata sandi semua akun <code>DemoCuti!2026</code></p>
                    <div class="demo-buttons">
                        <?php foreach (['mahasiswa.a' => 'Mahasiswa Semester 4', 'mahasiswa.baru' => 'Mahasiswa Semester 1', 'mahasiswa.b' => 'Mahasiswa B', 'staf' => 'Staf', 'kaprodi' => 'Kaprodi', 'operator' => 'Operator', 'dosen' => 'Dosen PA', 'dosen.b' => 'Dosen B'] as $account => $label): ?>
                            <button type="button" data-demo="<?= h($account) ?>"><?= h($label) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <small>Pilih peran untuk mengisi formulir masuk.</small>
                </details>
            <?php endif; ?>
            <footer class="login-footer">Universitas Lampung <span>·</span> Tugas Sistem Informasi</footer>
        </div>
    </section>
</main>

