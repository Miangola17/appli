<?php
/**
 * @var \app\core\ListQuery $list
 * @var array $adherents
 * @var string $statut
 * @var string $du
 * @var string $au
 * @var bool $filtered
 */
?>
<div class="page-head">
    <div>
        <h1><?= tr('Adhérents') ?></h1>
        <p class="page-head__sub">Lecteurs inscrits à la bibliothèque.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/adherents/nouveau">＋ <?= tr('Nouvel adhérent') ?></a>
    </div>
</div>

<form method="get" action="/adherents" class="filters" role="search" data-filters>
    <div class="field field--grow">
        <label for="q">Rechercher</label>
        <input type="search" id="q" name="q" value="<?= e($list->search()) ?>" placeholder="Nom, prénom, n° de carte, e-mail" data-autosubmit-delay>
    </div>
    <div class="field">
        <label for="statut">Emprunts</label>
        <select id="statut" name="statut" data-autosubmit>
            <option value="">Tous les adhérents</option>
            <option value="avec_emprunt"<?= $statut === 'avec_emprunt' ? ' selected' : '' ?>>Avec emprunt en cours</option>
            <option value="en_retard"<?= $statut === 'en_retard' ? ' selected' : '' ?>>Avec emprunt en retard</option>
            <option value="sans_emprunt"<?= $statut === 'sans_emprunt' ? ' selected' : '' ?>>Sans emprunt en cours</option>
        </select>
    </div>
    <div class="field">
        <label for="inscrit_du">Inscrit du</label>
        <input type="date" id="inscrit_du" name="inscrit_du" value="<?= e($du) ?>">
    </div>
    <div class="field">
        <label for="inscrit_au">au</label>
        <input type="date" id="inscrit_au" name="inscrit_au" value="<?= e($au) ?>">
    </div>
    <input type="hidden" name="tri" value="<?= e($list->sort()) ?>">
    <input type="hidden" name="ordre" value="<?= e($list->direction()) ?>">
    <div class="filters__actions">
        <button type="submit" class="btn btn--secondary"><?= tr('Filtrer') ?></button>
        <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e($list->resetUrl()) ?>"><?= tr('Réinitialiser') ?></a><?php endif; ?>
    </div>
</form>

<?php if (!$adherents): ?>
    <?php Flight::view()->render('partials/empty', ['filtered' => $filtered, 'resetUrl' => $list->resetUrl(), 'emptyText' => 'Aucun adhérent pour le moment.', 'createUrl' => '/adherents/nouveau', 'createLabel' => 'Inscrire le premier adhérent']); ?>
<?php else: ?>
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th scope="col"><?= sort_link($list, 'numero_carte', 'N° carte') ?></th>
                    <th scope="col"><?= sort_link($list, 'nom', 'Nom') ?></th>
                    <th scope="col">Contact</th>
                    <th scope="col"><?= sort_link($list, 'date_inscription', 'Inscription') ?></th>
                    <th scope="col" class="num"><?= sort_link($list, 'en_cours', 'Emprunts en cours') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($adherents as $a): ?>
                    <tr>
                        <td><span class="mono"><?= e($a['numero_carte']) ?></span></td>
                        <td><a class="row-link" href="/adherents/<?= (int) $a['id'] ?>"><?= e($a['nom']) ?> <?= e($a['prenom']) ?></a></td>
                        <td class="muted"><?= e($a['telephone'] ?: ($a['email'] ?: '—')) ?></td>
                        <td><?= date_fr($a['date_inscription']) ?></td>
                        <td class="num">
                            <?= (int) $a['nb_en_cours'] ?>
                            <?php if ((int) $a['nb_retard'] > 0): ?><span class="badge badge--danger">⚠ <?= (int) $a['nb_retard'] ?> en retard</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php Flight::view()->render('partials/pagination', ['list' => $list]); ?>
<?php endif; ?>
