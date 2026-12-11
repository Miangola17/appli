<?php
/**
 * Historique d'un element (lignes du journal), lecture seule.
 *
 * @var array $historique
 */
use app\models\AuditLog;
?>
<section class="card">
    <h2 class="card__title"><?= tr('Historique') ?></h2>
    <?php if (!$historique): ?>
        <p class="muted">Aucune action enregistrée pour cet élément.</p>
    <?php else: ?>
        <ol class="timeline">
            <?php foreach ($historique as $h): ?>
                <li>
                    <time datetime="<?= e($h['created_at']) ?>"><?= date_fr($h['created_at'], true) ?></time>
                    <strong><?= e(action_label($h['action'])) ?></strong>
                    par <?= e($h['user_nom'] ?? 'système') ?>
                    <?php if ($h['details_array']): ?><span class="muted"> — <?= e(AuditLog::describe($h['details_array'])) ?></span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
