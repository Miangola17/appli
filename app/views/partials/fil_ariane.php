<?php
/**
 * Fil d'Ariane
 * @param array $items Liste des éléments du fil d'Ariane
 *                      Chaque élément doit avoir 'label' et 'url' (optionnel pour le dernier)
 */
if (empty($items)) {
    return;
}
?>

<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <ol class="breadcrumb-list">
        <li class="breadcrumb-item">
            <a href="/">Accueil</a>
        </li>
        <?php foreach ($items as $index => $item): ?>
            <?php $isLast = $index === count($items) - 1; ?>
            <li class="breadcrumb-item <?= $isLast ? 'breadcrumb-item-active' : '' ?>">
                <?php if ($isLast || empty($item['url'])): ?>
                    <span><?= e($item['label']) ?></span>
                <?php else: ?>
                    <a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
