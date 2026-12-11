<?php
/**
 * @var array $livre
 * @var array $empruntsEnCours
 * @var int $nbEmpruntsTotal
 * @var array $historique
 * @var string $backUrl
 */
$id = (int) $livre['id'];
$empruntes = (int) $livre['nb_exemplaires'] - (int) $livre['nb_disponibles'];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Livre · <span class="mono"><?= e($livre['isbn']) ?></span></p>
        <h1><?= e($livre['titre']) ?></h1>
        <p class="page-head__sub"><?= e($livre['auteur']) ?><?= $livre['annee'] ? ' · ' . e($livre['annee']) : '' ?></p>
    </div>
    <div class="page-head__actions">
        <?php if ((int) $livre['nb_disponibles'] > 0): ?>
            <a class="btn btn--primary" href="/emprunts/nouveau?livre=<?= $id ?>">＋ <?= tr('Prêter ce livre') ?></a>
        <?php endif; ?>
        <?php if (can('gestionnaire')): ?>
            <a class="btn btn--secondary" href="/livres/<?= $id ?>/modifier"><?= tr('Modifier') ?></a>
            <form method="post" action="/livres/<?= $id ?>/supprimer" data-confirm="Mettre « <?= e($livre['titre']) ?> » à la corbeille ? Les emprunts passés resteront lisibles.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger-ghost"<?= $empruntes > 0 ? ' disabled title="Impossible : des exemplaires sont empruntés"' : '' ?>><?= tr('Supprimer') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--2">
    <section class="card">
        <h2 class="card__title"><?= tr('Informations') ?></h2>
        <dl class="details">
            <dt>Catégorie</dt><dd><?php if ($livre['categorie_nom'] && !$livre['categorie_supprimee']): ?><a href="/categories/<?= (int) $livre['categorie_id'] ?>"><?= e($livre['categorie_nom']) ?></a><?php else: ?><?= e($livre['categorie_nom'] ?? '—') ?><?php endif; ?></dd>
            <dt>Éditeur</dt><dd><?= e($livre['editeur'] ?: '—') ?></dd>
            <dt>Année</dt><dd><?= e($livre['annee'] ?: '—') ?></dd>
            <dt>ISBN</dt><dd class="mono"><?= e($livre['isbn']) ?></dd>
            <dt>Ajouté le</dt><dd><?= date_fr($livre['created_at']) ?></dd>
        </dl>
    </section>
    <section class="card">
        <h2 class="card__title"><?= tr('Exemplaires') ?></h2>
        <div class="mini-stats">
            <div><strong><?= (int) $livre['nb_disponibles'] ?></strong><span>disponible(s)</span></div>
            <div><strong><?= $empruntes ?></strong><span>emprunté(s)</span></div>
            <div><strong><?= (int) $livre['nb_exemplaires'] ?></strong><span>au total</span></div>
        </div>
        <?php if ((int) $livre['nb_disponibles'] === 0): ?><p class="badge badge--warning">Aucun exemplaire disponible actuellement</p><?php endif; ?>
        <p class="muted small">Emprunté <?= $nbEmpruntsTotal ?> fois depuis son entrée au catalogue.</p>
    </section>
</div>

<section class="card card--flush">
    <h2 class="card__title card__title--pad"><?= tr('Exemplaires actuellement empruntés') ?></h2>
    <?php if (!$empruntsEnCours): ?>
        <p class="muted pad">Aucun exemplaire n'est emprunté en ce moment.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th scope="col">Emprunt</th><th scope="col">Adhérent</th><th scope="col">Emprunté le</th><th scope="col">Retour prévu</th><th scope="col">Statut</th></tr></thead>
            <tbody>
            <?php foreach ($empruntsEnCours as $e): ?>
                <tr>
                    <td><?php if (can('gestionnaire') || (int) $e['user_id'] === \app\core\Auth::id()): ?><a class="row-link" href="/emprunts/<?= (int) $e['id'] ?>">n° <?= (int) $e['id'] ?></a><?php else: ?>n° <?= (int) $e['id'] ?><?php endif; ?></td>
                    <td><a href="/adherents/<?= (int) $e['adherent_id'] ?>"><?= e($e['adherent_prenom'] . ' ' . $e['adherent_nom']) ?></a></td>
                    <td><?= date_fr($e['date_emprunt']) ?></td>
                    <td><?= date_fr($e['date_retour_prevue']) ?></td>
                    <td><?= badge_emprunt($e) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<?php if (can('gestionnaire')) Flight::view()->render('partials/history', ['historique' => $historique]); ?>

<p><a class="btn btn--ghost" href="<?= e($backUrl) ?>">‹ <?= tr('Retour à la liste') ?></a></p>
