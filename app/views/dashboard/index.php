<?php
$periodOptions = [
    3 => '3 derniers mois',
    6 => '6 derniers mois',
    12 => '12 derniers mois'
];
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
$monthLabelsJson = json_encode($monthLabels, $jsonFlags);
$monthValuesJson = json_encode($monthValues, $jsonFlags);
$categoryLabelsJson = json_encode($categoryLabels, $jsonFlags);
$categoryValuesJson = json_encode($categoryValues, $jsonFlags);
$snapshotPeriod = 'Situation au ' . $calculatedAt;
?>

<div class="page-header">
    <div class="page-header__title">
        <h1>Tableau de bord</h1>
    </div>
</div>

<div class="page-content dashboard">
    <section class="dashboard-period card" aria-labelledby="dashboard-period-title">
        <div class="card__body">
            <form action="/tableau-de-bord" method="GET" class="dashboard-period__form">
                <div>
                    <h2 id="dashboard-period-title">Période d’analyse</h2>
                    <p>Du <?= e($periodStart) ?> au <?= e($periodEnd) ?>. Données calculées le <?= e($calculatedAt) ?>.</p>
                </div>
                <div class="dashboard-period__controls">
                    <label for="periode">Afficher</label>
                    <select id="periode" name="periode" class="form-select">
                        <?php foreach ($periodOptions as $months => $label): ?>
                            <option value="<?= e($months) ?>" <?= $periodMonths === $months ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Appliquer</button>
                </div>
            </form>
        </div>
    </section>

    <section class="dashboard-kpis" aria-label="Indicateurs clés">
        <article class="dashboard-kpi card">
            <a href="/emprunts?statut=en_cours" class="dashboard-kpi__link">
                <span class="dashboard-kpi__label">Emprunts en cours</span>
                <strong class="dashboard-kpi__value"><?= e($activeLoans) ?></strong>
                <span class="dashboard-kpi__description">Emprunts actifs, hors suppressions logiques.</span>
            </a>
            <p class="dashboard-kpi__period">Période : <?= e($snapshotPeriod) ?><br>Calculé le <?= e($calculatedAt) ?></p>
        </article>

        <article class="dashboard-kpi dashboard-kpi--warning card">
            <a href="/emprunts?en_retard=1" class="dashboard-kpi__link">
                <span class="dashboard-kpi__label">Emprunts en retard</span>
                <strong class="dashboard-kpi__value"><?= e($overdueLoans) ?></strong>
                <span class="dashboard-kpi__description">Retour prévu avant aujourd’hui.</span>
            </a>
            <p class="dashboard-kpi__period">Période : <?= e($snapshotPeriod) ?><br>Calculé le <?= e($calculatedAt) ?></p>
        </article>

        <article class="dashboard-kpi card">
            <a href="/livres?disponible=1" class="dashboard-kpi__link">
                <span class="dashboard-kpi__label">Livres disponibles</span>
                <strong class="dashboard-kpi__value"><?= e($availableTitles) ?> / <?= e($totalTitles) ?></strong>
                <span class="dashboard-kpi__description">Titres ayant au moins un exemplaire disponible / titres actifs.</span>
            </a>
            <p class="dashboard-kpi__period">Période : <?= e($snapshotPeriod) ?><br>Calculé le <?= e($calculatedAt) ?></p>
        </article>

        <article class="dashboard-kpi card">
            <a href="<?= e($newAdherentsUrl) ?>" class="dashboard-kpi__link">
                <span class="dashboard-kpi__label">Nouveaux adhérents</span>
                <strong class="dashboard-kpi__value"><?= e($newAdherents) ?></strong>
                <span class="dashboard-kpi__description">Inscriptions pendant la période sélectionnée.</span>
            </a>
            <p class="dashboard-kpi__period">Période : du <?= e($periodStart) ?> au <?= e($periodEnd) ?><br>Calculé le <?= e($calculatedAt) ?></p>
        </article>
    </section>

    <section class="dashboard-charts" aria-label="Graphiques d’activité">
        <article class="dashboard-panel card">
            <div class="card__body">
                <h2>Emprunts par mois</h2>
                <p>Nombre d’emprunts non annulés ni supprimés. Chart.js est utilisé pour ses graphiques en barres responsives ; un tableau de données reste disponible ci-dessous.</p>
                <div class="dashboard-chart">
                    <?php if (!$hasMonthlyData): ?>
                        <p class="dashboard-empty" role="status">Aucun emprunt sur cette période.</p>
                    <?php else: ?>
                        <p id="loans-by-month-status" class="dashboard-chart-loading" role="status" aria-live="polite">
                            Préparation du graphique… Les données restent disponibles dans le tableau.
                        </p>
                        <canvas id="loans-by-month" role="img" aria-label="Graphique en barres des emprunts par mois"></canvas>
                    <?php endif; ?>
                </div>
                <details class="dashboard-data">
                    <summary>Afficher les données du graphique</summary>
                    <table class="table table--compact">
                        <thead><tr><th>Mois</th><th>Emprunts</th></tr></thead>
                        <tbody>
                            <?php foreach ($monthLabels as $index => $label): ?>
                                <tr><td><?= e($label) ?></td><td><?= e($monthValues[$index]) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
                <p class="dashboard-chart__period">Période : <?= e($periodStart) ?> – <?= e($periodEnd) ?> · Calculé le <?= e($calculatedAt) ?></p>
            </div>
        </article>

        <article class="dashboard-panel card">
            <div class="card__body">
                <h2>Exemplaires empruntés par catégorie</h2>
                <p>Quantités empruntées, regroupées par catégorie sur la même période.</p>
                <?php if ($categoryLabels === []): ?>
                    <p class="dashboard-empty" role="status">Aucune donnée d’emprunt pour cette période.</p>
                <?php else: ?>
                    <div class="dashboard-chart dashboard-chart--horizontal">
                        <p id="loans-by-category-status" class="dashboard-chart-loading" role="status" aria-live="polite">
                            Préparation du graphique… Les données restent disponibles dans le tableau.
                        </p>
                        <canvas id="loans-by-category" role="img" aria-label="Graphique en barres horizontales des exemplaires empruntés par catégorie"></canvas>
                    </div>
                <?php endif; ?>
                <details class="dashboard-data">
                    <summary>Afficher les données du graphique</summary>
                    <?php if ($categoryLabels === []): ?>
                        <p>Aucune donnée disponible.</p>
                    <?php else: ?>
                        <table class="table table--compact">
                            <thead><tr><th>Catégorie</th><th>Exemplaires empruntés</th></tr></thead>
                            <tbody>
                                <?php foreach ($categoryLabels as $index => $label): ?>
                                    <tr><td><?= e($label) ?></td><td><?= e($categoryValues[$index]) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </details>
                <p class="dashboard-chart__period">Période : <?= e($periodStart) ?> – <?= e($periodEnd) ?> · Calculé le <?= e($calculatedAt) ?></p>
            </div>
        </article>
    </section>

    <section class="dashboard-alerts" aria-label="Alertes de la bibliothèque">
        <article class="dashboard-panel card">
            <div class="card__body">
                <h2>Emprunts en retard</h2>
                <?php if ($overdueList === []): ?>
                    <p class="dashboard-empty">Aucun emprunt en retard.</p>
                <?php else: ?>
                    <ul class="dashboard-alert-list">
                        <?php foreach ($overdueList as $emprunt): ?>
                            <li>
                                <a href="/emprunts/<?= e($emprunt['id']) ?>">
                                    Emprunt #<?= e($emprunt['id']) ?> — <?= e($emprunt['adherent_prenom']) ?> <?= e($emprunt['adherent_nom']) ?>
                                </a>
                                <span>Retour prévu le <?= e($emprunt['date_retour_prevue']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="/emprunts?en_retard=1" class="btn btn-secondary">Voir tous les retards</a>
                <?php endif; ?>
            </div>
        </article>

        <article class="dashboard-panel card">
            <div class="card__body">
                <h2>Livres sans exemplaire disponible</h2>
                <?php if ($outOfStockBooks === []): ?>
                    <p class="dashboard-empty">Tous les livres actifs ont au moins un exemplaire disponible.</p>
                <?php else: ?>
                    <ul class="dashboard-alert-list">
                        <?php foreach ($outOfStockBooks as $livre): ?>
                            <li>
                                <a href="/livres/<?= e($livre['id']) ?>"><?= e($livre['titre']) ?></a>
                                <span>ISBN <?= e($livre['isbn']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="/livres?disponible=0" class="btn btn-secondary">Voir tous les livres indisponibles</a>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <section class="dashboard-shortcuts card" aria-labelledby="dashboard-shortcuts-title">
        <div class="card__body">
            <h2 id="dashboard-shortcuts-title">Raccourcis</h2>
            <a href="/emprunts/nouveau" class="btn btn-primary">Nouvel emprunt</a>
            <a href="/livres/nouveau" class="btn btn-secondary">Ajouter un livre</a>
        </div>
    </section>
</div>

<script id="chartjs-library" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer nonce="<?= e($cspNonce) ?>"></script>
<script nonce="<?= e($cspNonce) ?>">
    const monthLabels = <?= $monthLabelsJson ?>;
    const monthValues = <?= $monthValuesJson ?>;
    const categoryLabels = <?= $categoryLabelsJson ?>;
    const categoryValues = <?= $categoryValuesJson ?>;

    const showChartStatus = (id, message) => {
        const status = document.getElementById(id);
        if (status) {
            status.textContent = message;
        }
    };

    const showChartFailure = () => {
        ['loans-by-month-status', 'loans-by-category-status'].forEach((id) => {
            const status = document.getElementById(id);
            if (status) {
                status.textContent = 'Graphique indisponible. Consultez le tableau des données ci-dessous.';
                status.classList.add('dashboard-chart-loading--error');
            }
        });
    };

    let chartsRendered = false;
    const renderDashboardCharts = () => {
        if (chartsRendered) {
            return;
        }
        if (!window.Chart) {
            showChartFailure();
            return;
        }

        chartsRendered = true;
        const monthCanvas = document.getElementById('loans-by-month');
        if (monthCanvas) {
            new Chart(monthCanvas, {
                type: 'bar',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Emprunts',
                        data: monthValues,
                        backgroundColor: '#235b4b',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
            document.getElementById('loans-by-month-status').hidden = true;
        }

        const categoryCanvas = document.getElementById('loans-by-category');
        if (categoryCanvas) {
            new Chart(categoryCanvas, {
                type: 'bar',
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        label: 'Exemplaires empruntés',
                        data: categoryValues,
                        backgroundColor: '#397b8a',
                        borderRadius: 4
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
            document.getElementById('loans-by-category-status').hidden = true;
        }
    };

    const chartLibrary = document.getElementById('chartjs-library');
    chartLibrary.addEventListener('load', renderDashboardCharts, { once: true });
    chartLibrary.addEventListener('error', showChartFailure, { once: true });
</script>
