<?php

/**
 * Partial pour l'état "liste vide"
 * 
 * Variables attendues :
 * - string $message : message à afficher (optionnel)
 * - string $resetUrl : URL pour réinitialiser les filtres (optionnel)
 * - string $resetLabel : label du bouton de réinitialisation (optionnel)
 */

$message = $message ?? 'Aucun élément trouvé';
$resetUrl = $resetUrl ?? null;
$resetLabel = $resetLabel ?? 'Réinitialiser les filtres';
?>

<div role="status">
    <p><?= e($message) ?></p>
    <?php if ($resetUrl): ?>
        <a href="<?= e($resetUrl) ?>">
            <?= e($resetLabel) ?>
        </a>
    <?php endif; ?>
</div>
