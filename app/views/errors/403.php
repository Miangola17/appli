<?php use app\core\Auth; ?>
<div class="error-page">
    <p class="error-page__code">403</p>
    <h1><?= tr('Accès refusé') ?></h1>
    <p><?= e($message ?? 'Vous n\'avez pas les droits nécessaires pour cette action.') ?></p>
    <p class="muted">Si vous pensez qu'il s'agit d'une erreur, contactez un administrateur.</p>
    <div class="error-page__actions">
        <a href="<?= e(Auth::homeUrl()) ?>" class="btn btn--primary"><?= tr('Retour à mon accueil') ?></a>
        <button type="button" class="btn btn--secondary" data-history-back>‹ <?= tr('Page précédente') ?></button>
    </div>
</div>
