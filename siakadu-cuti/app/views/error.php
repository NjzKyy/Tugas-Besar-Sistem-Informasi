<section class="card error-card">
    <?php if ($page === 'forbidden'): ?>
        <h1>Akses tidak tersedia</h1>
        <p>Akun ini tidak memiliki akses ke halaman, dokumen, atau tindakan tersebut.</p>
    <?php elseif ($page === 'unavailable'): ?>
        <h1>Layanan belum tersedia</h1>
        <p>Periksa konfigurasi database dan log server, lalu coba lagi.</p>
    <?php else: ?>
        <h1>Halaman tidak ditemukan</h1>
        <p>Gunakan menu untuk kembali ke pengajuan cuti.</p>
    <?php endif; ?>
    <a class="button primary" href="<?= h(app_url($user ? 'dashboard' : 'login')) ?>">Kembali <?= icon('arrow') ?></a>
</section>

