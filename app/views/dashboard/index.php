<?php
/**
 * @var string $periode
 * @var array $periodes
 * @var string $du
 * @var string $au
 * @var string $calculeLe
 * @var array $etat
 * @var array $stock
 * @var int $seuilStockBas
 * @var int $empruntsPeriode
 * @var int $nouveauxAdherents
 * @var array $evolution
 * @var bool $parJour
 * @var array $parCategorie
 * @var array $retards
 */
$maxEvol = max(1, ...array_column($evolution, 'total'));
$maxCat = $parCategorie ? max(1, ...array_map('intval', array_column($parCategorie, 'total'))) : 1;
$tauxDispo = (int) $stock['exemplaires'] > 0 ? round(100 * (int) $stock['disponibles'] / (int) $stock['exemplaires']) : 0;
$libellePeriode = $periodes[$periode];
$q = fn (array $p) => '?' . http_build_query($p);
?>
<div class="page-head">
    <div>
        <h1><?= tr('Tableau de bord') ?></h1>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/emprunts/nouveau">＋ <?= tr('Nouvel emprunt') ?></a>
        <a class="btn btn--secondary" href="/livres/nouveau">＋ <?= tr('Ajouter un livre') ?></a>
    </div>
</div>

<form method="get" action="/tableau-de-bord" class="segmented" aria-label="Période">
    <span class="segmented__label">Période :</span>
    <?php foreach ($periodes as $key => $label): ?>
        <a class="segmented__item<?= $key === $periode ? ' is-active' : '' ?>" href="/tableau-de-bord?periode=<?= e($key) ?>"<?= $key === $periode ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</form>

<div class="kpis">
    <a class="kpi" href="/emprunts?statut=en_cours">
        <span class="kpi__label">Emprunts en cours</span>
        <strong class="kpi__value"><?= nombre($etat['en_cours']) ?></strong>
        <span class="kpi__meta">aujourd'hui · voir la liste ›</span>
    </a>
    <a class="kpi<?= (int) $etat['en_retard'] > 0 ? ' kpi--alert' : '' ?>" href="/emprunts?statut=en_retard">
        <span class="kpi__label"><?= (int) $etat['en_retard'] > 0 ? '⚠ ' : '' ?>Emprunts en retard</span>
        <strong class="kpi__value"><?= nombre($etat['en_retard']) ?></strong>
        <span class="kpi__meta">retour prévu dépassé · aujourd'hui ›</span>
    </a>
    <a class="kpi" href="/emprunts<?= e($q(['du' => $du, 'au' => $au])) ?>">
        <span class="kpi__label">Emprunts enregistrés</span>
        <strong class="kpi__value"><?= nombre($empruntsPeriode) ?></strong>
        <span class="kpi__meta"><?= e($libellePeriode) ?> ›</span>
    </a>
    <a class="kpi" href="/livres?disponibilite=disponible">
        <span class="kpi__label">Exemplaires disponibles</span>
        <strong class="kpi__value"><?= nombre($stock['disponibles']) ?> <small>/ <?= nombre($stock['exemplaires']) ?></small></strong>
        <span class="kpi__meta"><?= $tauxDispo ?> % du fonds · aujourd'hui ›</span>
    </a>
    <a class="kpi" href="/adherents<?= e($q(['inscrit_du' => $du, 'inscrit_au' => $au])) ?>">
        <span class="kpi__label">Nouveaux adhérents</span>
        <strong class="kpi__value"><?= nombre($nouveauxAdherents) ?></strong>
        <span class="kpi__meta"><?= e($libellePeriode) ?> ›</span>
    </a>
</div>

<div class="grid grid--dash">
    <section class="card">
        <h2 class="card__title"><?= tr('Emprunts par') ?> <?= tr($parJour ? 'jour' : 'mois') ?></h2>
        <p class="muted small"><?= e($libellePeriode) ?> · nombre d'emprunts enregistrés (date d'emprunt).</p>
        <?php if (array_sum(array_column($evolution, 'total')) === 0): ?>
            <p class="empty empty--small">Aucun emprunt sur cette période.</p>
        <?php else: ?>
            <div class="chart-v<?= count($evolution) > 14 ? ' chart-v--dense' : '' ?>" role="img" aria-label="Histogramme des emprunts par <?= $parJour ? 'jour' : 'mois' ?>">
                <?php foreach ($evolution as $i => $point): ?>
                    <div class="chart-v__col" title="<?= e($point['label']) ?> : <?= (int) $point['total'] ?> emprunt(s)">
                        <span class="chart-v__value"><?= (int) $point['total'] ?: '' ?></span>
                        <span class="chart-v__bar" style="--h: <?= round(100 * $point['total'] / $maxEvol) ?>%"></span>
                        <span class="chart-v__label<?= (count($evolution) > 14 && $i % 3 !== 0) ? ' is-hidden' : '' ?>"><?= e($point['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <table class="sr-only"><caption>Emprunts par <?= $parJour ? 'jour' : 'mois' ?></caption>
                <?php foreach ($evolution as $point): ?><tr><th scope="row"><?= e($point['label']) ?></th><td><?= (int) $point['total'] ?></td></tr><?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2 class="card__title"><?= tr('Livres empruntés par catégorie') ?></h2>
        <p class="muted small"><?= e($libellePeriode) ?> · nombre d'exemplaires prêtés (hors emprunts annulés).</p>
        <?php if (!$parCategorie): ?>
            <p class="empty empty--small">Aucun prêt sur cette période.</p>
        <?php else: ?>
            <ul class="chart-h">
                <?php foreach ($parCategorie as $cat): ?>
                    <li>
                        <a href="/livres?categorie=<?= (int) $cat['id'] ?>" class="chart-h__label"><?= e($cat['label']) ?></a>
                        <span class="chart-h__track"><span class="chart-h__bar" style="--w: <?= round(100 * $cat['total'] / $maxCat) ?>%"></span></span>
                        <span class="chart-h__value"><?= (int) $cat['total'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="grid grid--2">
    <section class="card card--flush">
        <div class="card__head">
            <h2 class="card__title">⚠ <?= tr('Retards les plus anciens') ?></h2>
            <?php if ((int) $etat['en_retard'] > 0): ?><a href="/emprunts?statut=en_retard&amp;tri=retour&amp;ordre=asc">Tout voir ›</a><?php endif; ?>
        </div>
        <?php if (!$retards): ?>
            <p class="muted pad">✓ Aucun emprunt en retard. Bravo !</p>
        <?php else: ?>
            <ul class="alert-list">
                <?php foreach ($retards as $r): ?>
                    <li>
                        <a href="/emprunts/<?= (int) $r['id'] ?>"><strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong> · emprunt n° <?= (int) $r['id'] ?></a>
                        <span class="badge badge--danger"><?= (int) $r['jours'] ?> j de retard</span>
                        <?php if ($r['telephone']): ?><span class="muted small">☎ <?= e($r['telephone']) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="card">
        <h2 class="card__title"><?= tr('Stock') ?></h2>
        <?php if ((int) $stock['titres_indisponibles'] > 0): ?>
            <p><span class="badge badge--warning">! <?= (int) $stock['titres_indisponibles'] ?> titre(s)</span> n'ont plus aucun exemplaire disponible.</p>
            <a class="btn btn--secondary btn--small" href="/livres?disponibilite=indisponible"><?= tr('Voir ces livres') ?></a>
        <?php else: ?>
            <p class="muted">✓ Tous les titres ont au moins un exemplaire disponible.</p>
        <?php endif; ?>
        <?php if ((int) $stock['titres_stock_bas'] > 0): ?>
            <p><span class="badge badge--warning">⚠ <?= (int) $stock['titres_stock_bas'] ?> titre(s)</span> ont un stock bas (<?= $seuilStockBas ?> exemplaire disponible ou moins; hors titres à 0).</p>
            <a class="btn btn--secondary btn--small" href="/livres?disponibilite=stock_bas"><?= tr('Voir les livres en stock bas') ?></a>
        <?php else: ?>
            <p class="muted">✓ Aucun livre en stock bas (seuil : <?= $seuilStockBas ?> exemplaire disponible ou moins).</p>
        <?php endif; ?>
        <div class="progress" role="img" aria-label="<?= $tauxDispo ?> % des exemplaires sont disponibles">
            <span style="--w: <?= $tauxDispo ?>%"></span>
        </div>
        <p class="muted small"><?= $tauxDispo ?> % des exemplaires sont en rayon.</p>
    </section>
</div>
