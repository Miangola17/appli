<?php
/**
 * @var array $categorie
 * @var array $stats
 * @var array $livres
 * @var array $historique
 * @var string $backUrl
 */
$id = (int) $categorie['id'];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Catégorie</p>
        <h1><?= e($categorie['nom']) ?></h1>
        <?php if ($categorie['description']): ?><p class="page-head__sub"><?= e($categorie['description']) ?></p><?php endif; ?>
    </div>
    <?php if (can('gestionnaire')): ?>
        <div class="page-head__actions">
            <a class="btn btn--primary" href="/livres/nouveau?categorie=<?= $id ?>">＋ <?= tr('Ajouter un livre') ?></a>
            <a class="btn btn--secondary" href="/categories/<?= $id ?>/modifier"><?= tr('Modifier') ?></a>
            <form method="post" action="/categories/<?= $id ?>/supprimer" data-confirm="Mettre la catégorie « <?= e($categorie['nom']) ?> » à la corbeille ?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger-ghost"<?= (int) $stats['nb_livres'] > 0 ? ' disabled title="Impossible : la catégorie contient des livres"' : '' ?>><?= tr('Supprimer') ?></button>
            </form>
        </div>
    <?php endif; ?>
</div>

<section class="card">
    <div class="mini-stats">
        <div><strong><?= (int) $stats['nb_livres'] ?></strong><span>titre(s)</span></div>
        <div><strong><?= (int) $stats['nb_exemplaires'] ?></strong><span>exemplaire(s)</span></div>
        <div><strong><?= (int) $stats['nb_disponibles'] ?></strong><span>disponible(s)</span></div>
    </div>
    <?php if ((int) $stats['nb_livres'] > 0 && can('gestionnaire')): ?>
        <p class="muted small">Une catégorie qui contient des livres ne peut pas être supprimée.</p>
    <?php endif; ?>
</section>

<section class="card card--flush">
    <div class="card__head">
        <h2 class="card__title"><?= tr('Livres de la catégorie') ?></h2>
        <?php if ((int) $stats['nb_livres'] > count($livres)): ?><a href="/livres?categorie=<?= $id ?>">Voir les <?= (int) $stats['nb_livres'] ?> livres ›</a><?php endif; ?>
    </div>
    <?php if (!$livres): ?>
        <p class="muted pad">Aucun livre dans cette catégorie.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th scope="col">Titre</th><th scope="col">Auteur</th><th scope="col">Année</th><th scope="col" class="num">Disponibles</th></tr></thead>
            <tbody>
            <?php foreach ($livres as $l): ?>
                <tr>
                    <td><a class="row-link" href="/livres/<?= (int) $l['id'] ?>"><?= e($l['titre']) ?></a></td>
                    <td><?= e($l['auteur']) ?></td>
                    <td><?= e($l['annee'] ?? '—') ?></td>
                    <td class="num"><?= (int) $l['nb_disponibles'] ?> / <?= (int) $l['nb_exemplaires'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<?php if (can('gestionnaire')) Flight::view()->render('partials/history', ['historique' => $historique]); ?>

<p><a class="btn btn--ghost" href="<?= e($backUrl) ?>">‹ <?= tr('Retour à la liste') ?></a></p>
