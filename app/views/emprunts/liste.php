<?php
/**
 * @var \app\core\ListQuery $list
 * @var array $emprunts
 * @var string $statut
 * @var string $du
 * @var string $au
 * @var int|null $adherentId
 * @var bool $filtered
 * @var string $title
 */
$tabs = ['' => 'Tous', 'en_cours' => 'En cours', 'en_retard' => 'En retard', 'rendu' => 'Rendus', 'annule' => 'Annulés'];
?>
<div class="page-head">
    <div>
        <h1><?= e(tr($title)) ?></h1>
        <p class="page-head__sub"><?= can('gestionnaire') ? 'Tous les emprunts de la bibliothèque.' : 'Les emprunts que vous avez enregistrés au guichet.' ?></p>
    </div>
    <div class="page-head__actions"><a class="btn btn--primary" href="/emprunts/nouveau">＋ <?= tr('Nouvel emprunt') ?></a></div>
</div>

<nav class="tabs" aria-label="Filtrer par statut">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="tabs__item<?= $statut === $key ? ' is-active' : '' ?>" href="<?= e($list->url(['statut' => $key ?: null, 'page' => null])) ?>"<?= $statut === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<form method="get" action="/emprunts" class="filters" role="search" data-filters>
    <div class="field field--grow">
        <label for="q">Rechercher</label>
        <input type="search" id="q" name="q" value="<?= e($list->search()) ?>" placeholder="Adhérent, n° de carte, titre ou auteur" data-autosubmit-delay>
    </div>
    <div class="field">
        <label for="du">Emprunté du</label>
        <input type="date" id="du" name="du" value="<?= e($du) ?>">
    </div>
    <div class="field">
        <label for="au">au</label>
        <input type="date" id="au" name="au" value="<?= e($au) ?>">
    </div>
    <?php foreach (['statut' => $statut, 'adherent' => $adherentId, 'tri' => $list->sort(), 'ordre' => $list->direction()] as $k => $val): if ($val === '' || $val === null) continue; ?>
        <input type="hidden" name="<?= e($k) ?>" value="<?= e($val) ?>">
    <?php endforeach; ?>
    <div class="filters__actions">
        <button type="submit" class="btn btn--secondary"><?= tr('Filtrer') ?></button>
        <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e($list->resetUrl()) ?>"><?= tr('Réinitialiser') ?></a><?php endif; ?>
    </div>
</form>

<?php if (!$emprunts): ?>
    <?php Flight::view()->render('partials/empty', ['filtered' => $filtered, 'resetUrl' => $list->resetUrl(), 'emptyText' => 'Aucun emprunt enregistré pour le moment.', 'createUrl' => '/emprunts/nouveau', 'createLabel' => 'Enregistrer un emprunt']); ?>
<?php else: ?>
    <div class="card card--flush">
        <div class="table-wrap"><table class="table">
            <thead><tr>
                <th scope="col"><?= sort_link($list, 'numero', 'N°') ?></th>
                <th scope="col"><?= sort_link($list, 'adherent', 'Adhérent') ?></th>
                <th scope="col">Livres</th>
                <th scope="col"><?= sort_link($list, 'date', 'Emprunté le') ?></th>
                <th scope="col"><?= sort_link($list, 'retour', 'Retour prévu') ?></th>
                <th scope="col"><?= sort_link($list, 'statut', 'Statut') ?></th>
                <?php if (can('gestionnaire')): ?><th scope="col">Enregistré par</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($emprunts as $em): ?>
                <tr class="<?= $em['en_retard'] ? 'is-late' : '' ?>">
                    <td><a class="row-link" href="/emprunts/<?= (int) $em['id'] ?>">n° <?= (int) $em['id'] ?></a></td>
                    <td><?= e($em['adherent_prenom'] . ' ' . $em['adherent_nom']) ?><br><span class="mono small muted"><?= e($em['numero_carte']) ?></span></td>
                    <td class="truncate" title="<?= e($em['livres']) ?>"><?= (int) $em['nb_livres'] ?> · <?= e($em['livres']) ?></td>
                    <td><?= date_fr($em['date_emprunt']) ?></td>
                    <td><?= date_fr($em['date_retour_prevue']) ?></td>
                    <td><?= badge_emprunt($em) ?></td>
                    <?php if (can('gestionnaire')): ?><td class="muted"><?= e($em['user_nom'] ?? '—') ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php Flight::view()->render('partials/pagination', ['list' => $list]); ?>
<?php endif; ?>
