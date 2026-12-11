<?php
/**
 * @var \app\core\ListQuery $list
 * @var array $livres
 * @var array $categories
 * @var int|null $categorieId
 * @var string $dispo
 * @var bool $filtered
 */
?>
<div class="page-head">
    <div>
        <h1><?= tr('Livres') ?></h1>
        <p class="page-head__sub">Catalogue et exemplaires disponibles.</p>
    </div>
    <?php if (can('gestionnaire')): ?>
        <div class="page-head__actions"><a class="btn btn--primary" href="/livres/nouveau">＋ <?= tr('Ajouter un livre') ?></a></div>
    <?php endif; ?>
</div>

<form method="get" action="/livres" class="filters" role="search" data-filters>
    <div class="field field--grow">
        <label for="q">Rechercher</label>
        <input type="search" id="q" name="q" value="<?= e($list->search()) ?>" placeholder="Titre, auteur ou ISBN" data-autosubmit-delay>
    </div>
    <div class="field">
        <label for="categorie">Catégorie</label>
        <select id="categorie" name="categorie" data-autosubmit>
            <option value="">Toutes</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $categorieId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="disponibilite">Disponibilité</label>
        <select id="disponibilite" name="disponibilite" data-autosubmit>
            <option value="">Tous</option>
            <option value="disponible"<?= $dispo === 'disponible' ? ' selected' : '' ?>>Disponible</option>
            <option value="indisponible"<?= $dispo === 'indisponible' ? ' selected' : '' ?>>Aucun exemplaire disponible</option>
            <option value="stock_bas"<?= $dispo === 'stock_bas' ? ' selected' : '' ?>>Stock bas (<?= \app\models\Livre::SEUIL_STOCK_BAS ?> disponible)</option>
        </select>
    </div>
    <input type="hidden" name="tri" value="<?= e($list->sort()) ?>">
    <input type="hidden" name="ordre" value="<?= e($list->direction()) ?>">
    <div class="filters__actions">
        <button type="submit" class="btn btn--secondary"><?= tr('Filtrer') ?></button>
        <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e($list->resetUrl()) ?>"><?= tr('Réinitialiser') ?></a><?php endif; ?>
    </div>
</form>

<?php if (!$livres): ?>
    <?php Flight::view()->render('partials/empty', ['filtered' => $filtered, 'resetUrl' => $list->resetUrl(), 'emptyText' => 'Le catalogue est vide.', 'createUrl' => can('gestionnaire') ? '/livres/nouveau' : null, 'createLabel' => 'Ajouter un livre']); ?>
<?php else: ?>
    <div class="card card--flush">
        <div class="table-wrap"><table class="table">
            <thead><tr>
                <th scope="col"><?= sort_link($list, 'titre', 'Titre') ?></th>
                <th scope="col"><?= sort_link($list, 'auteur', 'Auteur') ?></th>
                <th scope="col"><?= sort_link($list, 'categorie', 'Catégorie') ?></th>
                <th scope="col" class="num"><?= sort_link($list, 'annee', 'Année') ?></th>
                <th scope="col" class="num"><?= sort_link($list, 'disponibles', 'Disponibles') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($livres as $l): ?>
                <tr>
                    <td><a class="row-link" href="/livres/<?= (int) $l['id'] ?>"><?= e($l['titre']) ?></a><br><span class="mono small muted"><?= e($l['isbn']) ?></span></td>
                    <td><?= e($l['auteur']) ?></td>
                    <td><?= e($l['categorie_nom'] ?? '—') ?></td>
                    <td class="num"><?= e($l['annee'] ?? '—') ?></td>
                    <td class="num">
                        <?php if ((int) $l['nb_disponibles'] === 0): ?>
                            <span class="badge badge--warning">Aucun · 0 / <?= (int) $l['nb_exemplaires'] ?></span>
                        <?php else: ?>
                            <?= (int) $l['nb_disponibles'] ?> / <?= (int) $l['nb_exemplaires'] ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php Flight::view()->render('partials/pagination', ['list' => $list]); ?>
<?php endif; ?>
