<?php if ($flash || $errorMessage):
    [$type, $message] = $flash ?? ['error', $errorMessage]; ?>
    <div class="notice <?= h($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
        <span aria-hidden="true"><?= $type === 'success' ? '✓' : '!' ?></span>
        <span><?= h($message) ?></span>
        <button class="icon-button" type="button" data-dismiss aria-label="Tutup notifikasi">×</button>
    </div>
<?php endif; ?>

