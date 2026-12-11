<?php

/**
 * Partial pour le fil d'Ariane (breadcrumb)
 * 
 * Variables attendues :
 * - array $items : tableau des éléments du breadcrumb
 *   Chaque élément doit avoir : label (string), url (string|null)
 *   Si url est null, l'élément est considéré comme l'élément actif (page courante)
 */

$items = $items ?? [];

if (empty($items)) {
    return;
}
?>

<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <ol class="breadcrumb__list">
        <?php foreach ($items as $index => $item): ?>
            <?php if ($index === count($items) - 1): ?>
                <!-- Élément actif (page courante) -->
                <li class="breadcrumb__item breadcrumb__item--active" aria-current="page">
                    <?= e($item['label']) ?>
                </li>
            <?php else: ?>
                <!-- Élément avec lien -->
                <li class="breadcrumb__item">
                    <?php if (isset($item['url']) && $item['url'] !== null): ?>
                        <a href="<?= e($item['url']) ?>" class="breadcrumb__link">
                            <?= e($item['label']) ?>
                        </a>
                    <?php else: ?>
                        <span class="breadcrumb__link"><?= e($item['label']) ?></span>
                    <?php endif; ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
