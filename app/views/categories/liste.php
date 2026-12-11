<?php
/**
 * @var \app\core\ListQuery $list
 * @var array $categories
 * @var bool $filtered
 */
?>
<div class="page-head">
    <div>
        <h1><?= tr('Catégories') ?></h1>
        <p class="page-head__sub">Genres utilisés pour classer les livres du catalogue.</p>
    </div>
    <?php if (can('gestionnaire')): ?>
        <div class="page-head__actions"><a class="btn btn--primary" href="/categories/nouveau">＋ <?= tr('Nouvelle catégorie') ?></a></div>
    <?php endif; ?>
</div>

<form method="get" action="/categories" class="filters" role="search" data-filters>
    <div class="field field--grow">
        <label for="q">Rechercher</label>
        <input type="search" id="q" name="q" value="<?= e($list->search()) ?>" placeholder="Nom ou description" data-autosubmit-delay>
    </div>
    <input type="hidden" name="tri" value="<?= e($list->sort()) ?>">
    <input type="hidden" name="ordre" value="<?= e($list->direction()) ?>">
    <div class="filters__actions">
        <button type="submit" class="btn btn--secondary"><?= tr('Rechercher') ?></button>
        <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e($list->resetUrl()) ?>"><?= tr('Réinitialiser') ?></a><?php endif; ?>
    </div>
</form>

<?php if (!$categories): ?>
    <?php Flight::view()->render('partials/empty', ['filtered' => $filtered, 'resetUrl' => $list->resetUrl(), 'emptyText' => 'Aucune catégorie pour le moment.', 'createUrl' => can('gestionnaire') ? '/categories/nouveau' : null, 'createLabel' => 'Créer une catégorie']); ?>
<?php else: ?>
    <div class="card card--flush">
        <div class="table-wrap"><table class="table">
            <thead><tr>
                <th scope="col"><?= sort_link($list, 'nom', 'Nom') ?></th>
                <th scope="col">Description</th>
                <th scope="col" class="num"><?= sort_link($list, 'livres', 'Livres') ?></th>
                <th scope="col" class="num"><?= sort_link($list, 'disponibles', 'Exemplaires disponibles') ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><a class="row-link" href="/categories/<?= (int) $c['id'] ?>"><?= e($c['nom']) ?></a></td>
                    <td class="muted"><?= e($c['description'] ?: '—') ?></td>
                    <td class="num"><a href="/livres?categorie=<?= (int) $c['id'] ?>"><?= (int) $c['nb_livres'] ?></a></td>
                    <td class="num"><?= (int) $c['nb_disponibles'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php Flight::view()->render('partials/pagination', ['list' => $list]); ?>
<?php endif; ?>
