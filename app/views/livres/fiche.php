<div class="page-header">
    <div class="page-header__title">
        <h1><?= e($livre['titre']) ?></h1>
    </div>
    <div class="page-header__actions">
        <a href="/livres" class="btn btn-secondary">Retour</a>
        <a href="/livres/<?= e($livre['id']) ?>/modifier" class="btn btn-primary">Modifier</a>
        <form action="/livres/<?= e($livre['id']) ?>/supprimer" method="POST" class="form-inline" data-disable-on-submit data-loading-text="Suppression..." onsubmit="return confirm('Supprimer ce livre ? Son historique d’emprunts sera conservé.')">
            <input type="hidden" name="_csrf_token" value="<?= e($csrf_token) ?>">
            <button type="submit" class="btn btn-danger">Supprimer</button>
        </form>
    </div>
</div>

<div class="page-content">
    <div class="card">
        <div class="card__body">
            <h2>Informations du livre</h2>
            <dl class="detail-list">
                <dt>ISBN</dt>
                <dd><?= e($livre['isbn']) ?></dd>
                <dt>Auteur</dt>
                <dd><?= e($livre['auteur']) ?></dd>
                <dt>Éditeur</dt>
                <dd><?= e($livre['editeur'] ?? '—') ?></dd>
                <dt>Année</dt>
                <dd><?= e($livre['annee'] ?? '—') ?></dd>
                <dt>Catégorie</dt>
                <dd><?= $livre['categorie_nom'] !== null ? '<a href="/categories/' . e($livre['categorie_id']) . '">' . e($livre['categorie_nom']) . '</a>' : 'Sans catégorie' ?></dd>
                <dt>Exemplaires disponibles</dt>
                <dd><?= e($livre['nb_disponibles']) ?> sur <?= e($livre['nb_exemplaires']) ?></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card__body">
            <h2>Emprunts en cours</h2>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Adhérent</th>
                            <th>Emprunt</th>
                            <th>Retour prévu</th>
                            <th>Quantité</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($empruntsEnCours)): ?>
                            <tr><td colspan="4" class="table-empty">Aucun emprunt en cours pour ce livre.</td></tr>
                        <?php else: ?>
                            <?php foreach ($empruntsEnCours as $emprunt): ?>
                                <tr>
                                    <td><?= e($emprunt['adherent_nom']) ?> <?= e($emprunt['adherent_prenom']) ?></td>
                                    <td><a href="/emprunts/<?= e($emprunt['emprunt_id']) ?>">#<?= e($emprunt['emprunt_id']) ?></a></td>
                                    <td><?= e($emprunt['date_retour_prevue']) ?></td>
                                    <td><?= e($emprunt['quantite']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
