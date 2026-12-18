<ol class="timeline">
    <?php foreach ($context['history'] as $event): ?>
        <li>
            <span class="timeline-dot" aria-hidden="true"></span>
            <time datetime="<?= h(str_replace(' ', 'T', $event['created_at'])) ?>"><?= h(app_date($event['created_at'])) ?> · <?= h(substr($event['created_at'], 11, 5)) ?> WIB</time>
            <strong><?= h(KRS_EVENTS[$event['event']]) ?></strong>
            <small><?= h($event['actor']) ?></small>
            <?php if ($event['note'] !== null): ?><p class="preserve-space"><?= h($event['note']) ?></p><?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>

