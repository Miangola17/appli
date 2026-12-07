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

<div class="empty-list" role="status">
    <div class="empty-list__icon" aria-hidden="true">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
    </div>
    <p class="empty-list__message"><?= e($message) ?></p>
    <?php if ($resetUrl): ?>
        <a href="<?= e($resetUrl) ?>" class="empty-list__action btn btn--secondary">
            <?= e($resetLabel) ?>
        </a>
    <?php endif; ?>
</div>
