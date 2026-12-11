<div class="error-page">
    <p class="error-page__code">500</p>
    <h1><?= tr('Une erreur inattendue est survenue') ?></h1>
    <p>Votre action n'a pas pu aboutir. Aucune donnée n'a été perdue : réessayez dans un instant.</p>
    <p class="muted">Le problème a été enregistré pour l'équipe technique.</p>
    <div class="error-page__actions">
        <a href="/" class="btn btn--primary"><?= tr('Retour à l\'accueil') ?></a>
        <button type="button" class="btn btn--secondary" data-history-back>‹ <?= tr('Page précédente') ?></button>
    </div>
</div>
