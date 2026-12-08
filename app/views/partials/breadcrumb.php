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

<nav aria-label="Fil d'Ariane">
    <ol>
        <?php foreach ($items as $index => $item): ?>
            <?php if ($index === count($items) - 1): ?>
                <li aria-current="page">
                    <?= e($item['label']) ?>
                </li>
            <?php else: ?>
                <li>
                    <?php if (isset($item['url']) && $item['url'] !== null): ?>
                        <a href="<?= e($item['url']) ?>">
                            <?= e($item['label']) ?>
                        </a>
                    <?php else: ?>
                        <span><?= e($item['label']) ?></span>
                    <?php endif; ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
