<?php use app\core\Auth; ?>
<div class="error-page">
    <p class="error-page__code">404</p>
    <h1><?= tr('Page introuvable') ?></h1>
    <p><?= e($message ?? 'L\'adresse demandée n\'existe pas. Elle a peut-être été mal saisie ou l\'élément a été supprimé.') ?></p>
    <div class="error-page__actions">
        <a href="<?= e(Auth::homeUrl()) ?>" class="btn btn--primary"><?= tr('Retour à l\'accueil') ?></a>
        <button type="button" class="btn btn--secondary" data-history-back>‹ <?= tr('Page précédente') ?></button>
    </div>
</div>
