<?php
/**
 * Etat "liste vide" avec consigne.
 *
 * @var bool $filtered vrai si la liste est vide a cause d'une recherche / d'un filtre
 * @var string $resetUrl
 * @var string $emptyText texte quand il n'y a aucune donnee
 * @var string|null $createUrl
 * @var string|null $createLabel
 */
?>
<div class="empty">
    <div class="empty__icon" aria-hidden="true"><?= $filtered ? '⌕' : '∅' ?></div>
    <?php if ($filtered): ?>
        <p class="empty__title">Aucun résultat ne correspond à votre recherche.</p>
        <p>Vérifiez l'orthographe, élargissez la période ou retirez un filtre.</p>
        <a class="btn btn--secondary" href="<?= e($resetUrl) ?>"><?= tr('Réinitialiser les filtres') ?></a>
    <?php else: ?>
        <p class="empty__title"><?= e($emptyText) ?></p>
        <?php if (!empty($createUrl)): ?>
            <a class="btn btn--primary" href="<?= e($createUrl) ?>"><?= e(tr($createLabel)) ?></a>
        <?php endif; ?>
    <?php endif; ?>
</div>
