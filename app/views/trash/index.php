<?php
/**
 * @var \app\core\ListQuery $list
 * @var array $items
 * @var string $type
 * @var bool $filtered
 */
$tabs = ['' => 'Tout', 'adherent' => 'Adhérents', 'livre' => 'Livres', 'categorie' => 'Catégories', 'emprunt' => 'Emprunts'];
?>
<div class="page-head">
    <div>
        <h1><?= tr('Corbeille') ?></h1>
        <p class="page-head__sub">Éléments supprimés : ils n'apparaissent plus dans les listes mais peuvent être restaurés.<?= can('administrateur') ? ' La suppression définitive est irréversible.' : ' Seul un administrateur peut les supprimer définitivement.' ?></p>
    </div>
</div>

<nav class="tabs" aria-label="Type d'élément">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="tabs__item<?= $type === $key ? ' is-active' : '' ?>" href="<?= e($list->url(['type' => $key ?: null, 'page' => null])) ?>"<?= $type === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<form method="get" action="/corbeille" class="filters" role="search" data-filters>
    <div class="field field--grow">
        <label for="q">Rechercher</label>
        <input type="search" id="q" name="q" value="<?= e($list->search()) ?>" placeholder="Nom, titre…" data-autosubmit-delay>
    </div>
    <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
    <div class="filters__actions">
        <button type="submit" class="btn btn--secondary"><?= tr('Rechercher') ?></button>
        <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e($list->resetUrl()) ?>"><?= tr('Réinitialiser') ?></a><?php endif; ?>
    </div>
</form>

<?php if (!$items): ?>
    <?php Flight::view()->render('partials/empty', ['filtered' => $filtered, 'resetUrl' => $list->resetUrl(), 'emptyText' => 'La corbeille est vide.']); ?>
<?php else: ?>
    <div class="card card--flush">
        <div class="table-wrap"><table class="table">
            <thead><tr>
                <th scope="col"><?= sort_link($list, 'type', 'Type') ?></th>
                <th scope="col"><?= sort_link($list, 'libelle', 'Élément') ?></th>
                <th scope="col"><?= sort_link($list, 'date', 'Supprimé le') ?></th>
                <th scope="col">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><span class="badge badge--muted"><?= e(entity_label($item['type'])) ?></span></td>
                    <td><?= e($item['libelle']) ?></td>
                    <td class="nowrap"><?= date_fr($item['deleted_at'], true) ?></td>
                    <td class="actions">
                        <form method="post" action="/corbeille/restaurer">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="<?= e($item['type']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button type="submit" class="btn btn--small btn--secondary">↺ <?= tr('Restaurer') ?></button>
                        </form>
                        <?php if (can('administrateur')): ?>
                            <form method="post" action="/corbeille/supprimer" data-confirm="Supprimer définitivement « <?= e($item['libelle']) ?> » ? Cette action est irréversible.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="type" value="<?= e($item['type']) ?>">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="btn btn--small btn--danger-ghost"><?= tr('Supprimer définitivement') ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php Flight::view()->render('partials/pagination', ['list' => $list]); ?>
<?php endif; ?>
